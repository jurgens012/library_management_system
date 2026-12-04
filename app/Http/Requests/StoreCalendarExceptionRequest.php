<?php

namespace App\Http\Requests;

use App\Enums\CalendarExceptionKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCalendarExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'exception_date' => ['required', 'date_format:Y-m-d'],
            'kind' => ['required', Rule::enum(CalendarExceptionKind::class)],
            'opens_at' => ['nullable', 'required_if:kind,closure,opening_override', 'date_format:H:i'],
            'closes_at' => ['nullable', 'required_if:kind,closure,opening_override', 'date_format:H:i', 'after:opens_at'],
            'label' => ['nullable', 'string', 'max:255'],
        ];
    }
}
