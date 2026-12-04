<?php

namespace App\Enums;

enum ChargeType: string
{
    case LateFee = 'late_fee';
    case Damage = 'damage';
}
