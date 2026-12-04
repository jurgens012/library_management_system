<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    private const int MAX_ACTIVE_RESERVATIONS = 2;

    public function reserve(User $member, Book $book): Reservation
    {
        return DB::transaction(function () use ($member, $book): Reservation {
            $member = User::query()->lockForUpdate()->findOrFail($member->getKey());

            if (! $member->hasRole('Member')) {
                throw ValidationException::withMessages([
                    'book_id' => 'Only Members can create reservations.',
                ]);
            }

            $book = Book::query()->lockForUpdate()->findOrFail($book->getKey());
            $activeCount = Reservation::query()
                ->where('member_id', $member->getKey())
                ->whereIn('status', [ReservationStatus::Waiting->value, ReservationStatus::Allocated->value])
                ->count();

            if ($activeCount >= self::MAX_ACTIVE_RESERVATIONS) {
                throw ValidationException::withMessages([
                    'book_id' => 'A member may have no more than two active reservations.',
                ]);
            }

            return Reservation::query()->create([
                'member_id' => $member->getKey(),
                'book_id' => $book->getKey(),
                'status' => ReservationStatus::Waiting,
                'requested_at' => CarbonImmutable::now('UTC'),
            ]);
        });
    }

    public function allocate(Reservation $reservation, BookCopy $copy, User $actor): Reservation
    {
        return DB::transaction(function () use ($reservation, $copy, $actor): Reservation {
            Book::query()->lockForUpdate()->findOrFail($reservation->book_id);
            $copy = BookCopy::query()->lockForUpdate()->findOrFail($copy->getKey());
            $reservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->getKey());

            if ($reservation->status !== ReservationStatus::Waiting) {
                throw ValidationException::withMessages([
                    'reservation' => 'Only waiting reservations may be allocated.',
                ]);
            }

            $firstWaiting = Reservation::query()
                ->where('book_id', $reservation->book_id)
                ->where('status', ReservationStatus::Waiting->value)
                ->orderBy('requested_at')
                ->orderBy('id')
                ->first();

            if ($firstWaiting?->getKey() !== $reservation->getKey()) {
                throw ValidationException::withMessages([
                    'reservation' => 'Reservations must be allocated in FIFO order.',
                ]);
            }

            if ($copy->book_id !== $reservation->book_id || $copy->status !== CopyStatus::Available) {
                throw ValidationException::withMessages([
                    'book_copy_id' => 'Choose an available copy of the reserved title.',
                ]);
            }

            $allocatedAt = CarbonImmutable::now('UTC');
            $reservation->book_copy_id = $copy->getKey();
            $reservation->allocated_by = $actor->getKey();
            $reservation->allocated_at = $allocatedAt;
            $reservation->status = ReservationStatus::Allocated;
            $reservation->save();

            $copy->status = CopyStatus::Reserved;
            $copy->save();

            return $reservation->refresh();
        });
    }

    public function cancel(Reservation $reservation): Reservation
    {
        return DB::transaction(function () use ($reservation): Reservation {
            $current = Reservation::query()->findOrFail($reservation->getKey());
            Book::query()->lockForUpdate()->findOrFail($current->book_id);
            $current = Reservation::query()->findOrFail($reservation->getKey());
            $copy = null;

            if ($current->book_copy_id !== null) {
                $copy = BookCopy::query()->lockForUpdate()->findOrFail($current->book_copy_id);
            }

            $reservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->getKey());

            if (! in_array($reservation->status, [ReservationStatus::Waiting, ReservationStatus::Allocated], true)) {
                throw ValidationException::withMessages([
                    'reservation' => 'Only active reservations may be cancelled.',
                ]);
            }

            if ($reservation->status === ReservationStatus::Allocated && $reservation->book_copy_id !== null) {
                if ($copy?->status === CopyStatus::Reserved) {
                    $copy->status = CopyStatus::Available;
                    $copy->save();
                }
            } elseif ($reservation->status === ReservationStatus::Allocated) {
                throw ValidationException::withMessages([
                    'reservation' => 'An allocated reservation has no physical copy recorded.',
                ]);
            }

            $reservation->status = ReservationStatus::Cancelled;
            $reservation->cancelled_at = CarbonImmutable::now('UTC');
            $reservation->save();

            return $reservation->refresh();
        });
    }
}
