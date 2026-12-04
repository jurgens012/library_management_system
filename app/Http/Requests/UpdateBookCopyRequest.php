<?php

namespace App\Http\Requests;

use App\Enums\CopyCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookCopyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('copies.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'accession_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('book_copies', 'accession_number')->ignore($this->route('copy')),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('book_copies', 'barcode')->ignore($this->route('copy')),
            ],
            'acquisition_date' => ['nullable', 'date'],
            'acquisition_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'condition' => ['required', Rule::enum(CopyCondition::class)],
            'shelf_location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:20000'],
        ];
    }
}
