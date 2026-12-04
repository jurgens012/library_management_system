<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;

class CancelReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $reservation = $this->route('reservation');

        return $user !== null && (
            $user->can('reservations.cancel')
            || (
                $reservation instanceof Reservation
                && $reservation->member_id === $user->getKey()
                && $user->can('reservations.cancel_own')
            )
        );
    }

    public function rules(): array
    {
        return [];
    }
}
