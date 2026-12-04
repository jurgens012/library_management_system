<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Waiting = 'waiting';
    case Allocated = 'allocated';
    case Fulfilled = 'fulfilled';
    case Cancelled = 'cancelled';
}
