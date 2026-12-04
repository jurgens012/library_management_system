<?php

namespace App\Enums;

enum CalendarExceptionKind: string
{
    case Holiday = 'holiday';
    case Closure = 'closure';
    case OpeningOverride = 'opening_override';
}
