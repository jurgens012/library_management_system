<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AllocateReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('reservations.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'book_copy_id' => ['required', 'integer', 'exists:book_copies,id'],
        ];
    }
}
