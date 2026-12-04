<?php

namespace App\Services;

use App\Enums\ChargeType;
use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Charge;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanService
{
    private const int MAX_ACTIVE_LOANS = 3;

    private const int LOAN_MINUTES = 14_400;

    private const int RENEWAL_WINDOW_MINUTES = 2_880;

    private const int MAX_RENEWALS = 2;

    private const int GRACE_MINUTES = 4_320;

    private const int FINE_PERIOD_MINUTES = 480;

    private const int FINE_PERIOD_CENTS = 5_000;

    private const int DAMAGE_CHARGE_CENTS = 120_000;

    public function __construct(
        private readonly OperatingTimeCalculator $operatingTime,
        private readonly MoneyAmount $money,
        private readonly ChargeBalance $chargeBalance,
    ) {}

    public function checkout(User $member, BookCopy $copy, User $actor, ?int $reservationId = null): Loan
    {
        return DB::transaction(function () use ($member, $copy, $actor, $reservationId): Loan {
            $member = User::query()->lockForUpdate()->findOrFail($member->getKey());
            Book::query()->lockForUpdate()->findOrFail($copy->book_id);
            $copy = BookCopy::query()->lockForUpdate()->findOrFail($copy->getKey());

            if (! $member->hasRole('Member')) {
                throw ValidationException::withMessages([
                    'member_id' => 'Loans can only be issued to registered Members.',
                ]);
            }

            if ($member->loans()->whereNull('returned_at')->count() >= self::MAX_ACTIVE_LOANS) {
                throw ValidationException::withMessages([
                    'member_id' => 'A member may have no more than three active loans.',
                ]);
            }

            $this->assertFineBalanceAllowsCheckout($member);

            if (Loan::query()->where('book_copy_id', $copy->getKey())->whereNull('returned_at')->exists()) {
                throw ValidationException::withMessages([
                    'book_copy_id' => 'This physical copy already has an active loan.',
                ]);
            }

            $reservation = null;

            if ($copy->status === CopyStatus::Reserved) {
                if ($reservationId === null) {
                    throw ValidationException::withMessages([
                        'reservation_id' => 'This copy is allocated to a reservation.',
                    ]);
                }

                $reservation = Reservation::query()
                    ->whereKey($reservationId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $reservation->status !== ReservationStatus::Allocated
                    || $reservation->member_id !== $member->getKey()
                    || $reservation->book_copy_id !== $copy->getKey()
                ) {
                    throw ValidationException::withMessages([
                        'reservation_id' => 'This copy is not allocated to the selected member.',
                    ]);
                }
            } elseif ($copy->status === CopyStatus::Available && $reservationId === null) {
                $waitingReservationExists = Reservation::query()
                    ->where('book_id', $copy->book_id)
                    ->where('status', ReservationStatus::Waiting->value)
                    ->exists();

                if ($waitingReservationExists) {
                    throw ValidationException::withMessages([
                        'book_copy_id' => 'Allocate the copy to the oldest waiting reservation before checkout.',
                    ]);
                }
            } elseif ($copy->status !== CopyStatus::Available || $reservationId !== null) {
                throw ValidationException::withMessages([
                    'book_copy_id' => 'Only available copies or copies allocated to this member can be checked out.',
                ]);
            }

            $settings = LibrarySetting::query()->findOrFail(1);
            $checkedOutAt = CarbonImmutable::now('UTC');
            $dueAt = $this->operatingTime->addMinutes($checkedOutAt, self::LOAN_MINUTES);

            $loan = Loan::query()->create([
                'member_id' => $member->getKey(),
                'book_copy_id' => $copy->getKey(),
                'checked_out_by' => $actor->getKey(),
                'checked_out_at' => $checkedOutAt,
                'due_at' => $dueAt,
                'renewal_count' => 0,
                'policy_snapshot' => [
                    'library_timezone' => $settings->library_timezone,
                    'settings_version' => $settings->version,
                    'loan_operating_minutes' => self::LOAN_MINUTES,
                ],
            ]);

            $copy->status = CopyStatus::Borrowed;
            $copy->save();

            if ($reservation !== null) {
                $reservation->status = ReservationStatus::Fulfilled;
                $reservation->fulfilled_at = $checkedOutAt;
                $reservation->save();
            }

            return $loan;
        });
    }

    public function renew(Loan $loan, User $actor): Loan
    {
        return DB::transaction(function () use ($loan, $actor): Loan {
            $loan = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());

            if ($loan->returned_at !== null) {
                throw ValidationException::withMessages(['loan' => 'A returned loan cannot be renewed.']);
            }

            if ($loan->renewal_count >= self::MAX_RENEWALS) {
                throw ValidationException::withMessages(['loan' => 'This loan has reached its renewal limit.']);
            }

            $renewedAt = CarbonImmutable::now('UTC');
            $remainingOperatingSeconds = $this->operatingTime->secondsBetween($renewedAt, $loan->due_at);

            if (
                $renewedAt->greaterThanOrEqualTo($loan->due_at)
                || $remainingOperatingSeconds > self::RENEWAL_WINDOW_MINUTES * 60
                || $remainingOperatingSeconds === 0
            ) {
                throw ValidationException::withMessages([
                    'loan' => 'Renewal is available only during the final 2,880 operating minutes before the due time.',
                ]);
            }

            $previousDueAt = $loan->due_at;
            $newDueAt = $this->operatingTime->addMinutes($previousDueAt, self::LOAN_MINUTES);
            $sequenceNumber = $loan->renewal_count + 1;

            $loan->renewal_count = $sequenceNumber;
            $loan->due_at = $newDueAt;
            $loan->save();

            $loan->renewals()->create([
                'processed_by' => $actor->getKey(),
                'sequence_number' => $sequenceNumber,
                'renewed_at' => $renewedAt,
                'previous_due_at' => $previousDueAt,
                'new_due_at' => $newDueAt,
                'operating_minutes_added' => self::LOAN_MINUTES,
            ]);

            return $loan->refresh();
        });
    }

    public function return(Loan $loan, User $actor, bool $damageConfirmed): Loan
    {
        return DB::transaction(function () use ($loan, $actor, $damageConfirmed): Loan {
            User::query()->lockForUpdate()->findOrFail($loan->member_id);
            $loan = Loan::query()->lockForUpdate()->findOrFail($loan->getKey());

            if ($loan->returned_at !== null) {
                throw ValidationException::withMessages(['loan' => 'This loan has already been returned.']);
            }

            $copy = BookCopy::query()->lockForUpdate()->findOrFail($loan->book_copy_id);

            if ($copy->status !== CopyStatus::Borrowed) {
                throw ValidationException::withMessages(['loan' => 'The physical copy is not marked as borrowed.']);
            }

            $returnedAt = CarbonImmutable::now('UTC');
            $settings = LibrarySetting::query()->findOrFail(1);
            $loan->returned_at = $returnedAt;
            $loan->returned_by = $actor->getKey();
            $loan->save();

            $copy->status = CopyStatus::Available;

            if ($damageConfirmed) {
                $copy->condition = CopyCondition::Damaged;
            }

            $copy->save();

            $overdueMinutes = $this->operatingTime->minutesBetween($loan->due_at, $returnedAt);
            $chargeableMinutes = max(0, $overdueMinutes - self::GRACE_MINUTES);
            $finePeriods = intdiv($chargeableMinutes, self::FINE_PERIOD_MINUTES);
            $lateFeeCents = $finePeriods * self::FINE_PERIOD_CENTS;

            if ($lateFeeCents > 0) {
                $this->createCharge(
                    $loan,
                    $actor,
                    ChargeType::LateFee,
                    $lateFeeCents,
                    [
                        'library_timezone' => $settings->library_timezone,
                        'settings_version' => $settings->version,
                        'due_at' => $loan->due_at->toIso8601String(),
                        'returned_at' => $returnedAt->toIso8601String(),
                        'overdue_operating_minutes' => $overdueMinutes,
                        'grace_operating_minutes' => self::GRACE_MINUTES,
                        'chargeable_operating_minutes' => $chargeableMinutes,
                        'complete_periods' => $finePeriods,
                        'period_operating_minutes' => self::FINE_PERIOD_MINUTES,
                        'period_amount' => '50.00',
                    ],
                    $returnedAt,
                );
            }

            if ($damageConfirmed) {
                $this->createCharge(
                    $loan,
                    $actor,
                    ChargeType::Damage,
                    self::DAMAGE_CHARGE_CENTS,
                    [
                        'settings_version' => $settings->version,
                        'damage_confirmed_by' => $actor->getKey(),
                        'amount' => '1200.00',
                    ],
                    $returnedAt,
                );
            }

            return $loan->refresh();
        });
    }

    private function assertFineBalanceAllowsCheckout(User $member): void
    {
        $settings = LibrarySetting::query()->findOrFail(1);

        if (! $settings->fine_restriction_enabled) {
            return;
        }

        if ($settings->fine_restriction_threshold === null) {
            throw ValidationException::withMessages([
                'library_settings' => 'Fine restrictions are enabled without a configured threshold.',
            ]);
        }

        if ($this->chargeBalance->forMember($member) > $this->money->toMinorUnits($settings->fine_restriction_threshold)) {
            throw ValidationException::withMessages([
                'member_id' => 'The member has an unpaid balance above the configured borrowing threshold.',
            ]);
        }
    }

    /**
     * @param  array<string, int|string>  $snapshot
     */
    private function createCharge(
        Loan $loan,
        User $actor,
        ChargeType $type,
        int $amountCents,
        array $snapshot,
        DateTimeInterface $issuedAt,
    ): Charge {
        return $loan->charges()->create([
            'member_id' => $loan->member_id,
            'created_by' => $actor->getKey(),
            'type' => $type,
            'amount' => $this->money->fromMinorUnits($amountCents),
            'calculation_snapshot' => $snapshot,
            'issued_at' => $issuedAt,
        ]);
    }
}
