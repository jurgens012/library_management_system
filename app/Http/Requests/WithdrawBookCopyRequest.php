<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WithdrawBookCopyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('copies.update') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
