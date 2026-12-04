<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWeeklyOperatingHoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'hours' => ['required', 'array', 'min:1'],
            'hours.*.id' => ['nullable', 'integer', 'exists:weekly_operating_hours,id'],
            'hours.*.day_of_week' => ['required', 'integer', 'between:1,7'],
            'hours.*.opens_at' => ['required', 'date_format:H:i'],
            'hours.*.closes_at' => ['required', 'date_format:H:i'],
            'hours.*.is_enabled' => ['required', 'boolean'],
        ];
    }
}
