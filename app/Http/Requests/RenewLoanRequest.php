<?php

namespace App\Http\Requests;

use App\Models\Loan;
use Illuminate\Foundation\Http\FormRequest;

class RenewLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $loan = $this->route('loan');

        return $user !== null && (
            $user->can('borrowings.renew')
            || ($loan instanceof Loan && $loan->member_id === $user->getKey() && $user->can('borrowings.renew_own'))
        );
    }

    public function rules(): array
    {
        return [];
    }
}
