<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('borrowings.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', 'exists:users,id'],
            'book_copy_id' => ['required', 'integer', 'exists:book_copies,id'],
            'reservation_id' => ['nullable', 'integer', 'exists:reservations,id'],
        ];
    }
}
