<?php

namespace App\Models;

use App\Enums\CalendarExceptionKind;
use Illuminate\Database\Eloquent\Model;

class CalendarException extends Model
{
    protected $fillable = ['exception_date', 'kind', 'opens_at', 'closes_at', 'label', 'is_active'];

    protected function casts(): array
    {
        return [
            'exception_date' => 'date',
            'kind' => CalendarExceptionKind::class,
            'is_active' => 'boolean',
        ];
    }
}
