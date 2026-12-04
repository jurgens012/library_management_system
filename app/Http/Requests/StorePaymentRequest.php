<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('payments.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', 'exists:users,id'],
            'idempotency_key' => ['required', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:20000'],
            'charge_ids' => ['required', 'array', 'min:1'],
            'charge_ids.*' => ['required', 'integer', 'distinct', 'exists:charges,id'],
            'allocations' => ['required', 'array'],
            'allocations.*' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
        ];
    }
}
