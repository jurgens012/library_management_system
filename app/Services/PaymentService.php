<?php

namespace App\Services;

use App\Models\Charge;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private readonly MoneyAmount $money,
        private readonly ChargeBalance $chargeBalance,
    ) {}

    /**
     * @param  list<array{charge_id: int, amount: string}>  $allocations
     */
    public function recordVerified(
        User $member,
        User $actor,
        array $allocations,
        string $idempotencyKey,
        ?string $reference,
        ?string $notes,
    ): Payment {
        return DB::transaction(function () use ($member, $actor, $allocations, $idempotencyKey, $reference, $notes): Payment {
            $member = User::query()->lockForUpdate()->findOrFail($member->getKey());

            if (! $member->hasRole('Member')) {
                throw ValidationException::withMessages([
                    'member_id' => 'Payments can only be recorded for registered Members.',
                ]);
            }

            if ($allocations === []) {
                throw ValidationException::withMessages([
                    'allocations' => 'A verified payment must allocate funds to at least one charge.',
                ]);
            }

            $normalized = [];

            foreach ($allocations as $allocation) {
                $chargeId = (int) $allocation['charge_id'];

                if (isset($normalized[$chargeId])) {
                    throw ValidationException::withMessages([
                        'allocations' => 'A charge may only appear once in a payment.',
                    ]);
                }

                $normalized[$chargeId] = $this->money->toMinorUnits($allocation['amount']);
            }

            ksort($normalized);
            $requestHash = hash('sha256', json_encode([
                'member_id' => $member->getKey(),
                'allocations' => $normalized,
                'reference' => $reference,
                'notes' => $notes,
            ], JSON_THROW_ON_ERROR));

            $existingPayment = Payment::query()
                ->where('member_id', $member->getKey())
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existingPayment !== null) {
                if (! hash_equals($existingPayment->request_hash, $requestHash)) {
                    throw ValidationException::withMessages([
                        'idempotency_key' => 'This idempotency key was already used for a different payment.',
                    ]);
                }

                return $existingPayment->load('allocations');
            }

            $chargeIds = array_keys($normalized);
            $charges = Charge::query()
                ->whereIn('id', $chargeIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($charges->count() !== count($normalized)) {
                throw ValidationException::withMessages([
                    'allocations' => 'One or more selected charges no longer exist.',
                ]);
            }

            $totalCents = 0;

            foreach ($normalized as $chargeId => $amountCents) {
                $charge = $charges->get($chargeId);

                if ($charge->member_id !== $member->getKey()) {
                    throw ValidationException::withMessages([
                        'allocations' => 'Payments can only be allocated to the selected member’s charges.',
                    ]);
                }

                if ($amountCents <= 0) {
                    throw ValidationException::withMessages([
                        'allocations' => 'Allocation amounts must be greater than zero.',
                    ]);
                }

                $chargeBalanceCents = $this->chargeBalance->forCharge($charge);

                if ($amountCents > $chargeBalanceCents) {
                    throw ValidationException::withMessages([
                        'allocations' => 'An allocation cannot exceed the charge’s unpaid balance.',
                    ]);
                }

                $totalCents += $amountCents;

                if ($totalCents > 999_999_999_999) {
                    throw ValidationException::withMessages([
                        'allocations' => 'The payment total exceeds the supported monetary range.',
                    ]);
                }
            }

            $payment = Payment::query()->create([
                'member_id' => $member->getKey(),
                'verified_by' => $actor->getKey(),
                'idempotency_key' => $idempotencyKey,
                'request_hash' => $requestHash,
                'reference' => $reference,
                'amount' => $this->money->fromMinorUnits($totalCents),
                'verified_at' => CarbonImmutable::now('UTC'),
                'notes' => $notes,
            ]);

            foreach ($normalized as $chargeId => $amountCents) {
                $payment->allocations()->create([
                    'charge_id' => $chargeId,
                    'amount' => $this->money->fromMinorUnits($amountCents),
                ]);
            }

            return $payment->load('allocations');
        });
    }
}
