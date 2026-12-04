<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReturnLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('borrowings.return') ?? false;
    }

    public function rules(): array
    {
        return [
            'damage_confirmed' => ['required', 'boolean'],
        ];
    }
}
