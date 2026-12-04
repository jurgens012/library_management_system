<?php

namespace App\Services;

use App\Enums\ChargeType;
use App\Models\Charge;
use App\Models\User;

class ChargeBalance
{
    public function __construct(private readonly MoneyAmount $money) {}

    public function forCharge(Charge $charge): int
    {
        $balance = $this->money->toMinorUnits($charge->amount);

        $allocations = $charge->relationLoaded('allocations')
            ? $charge->allocations
            : $charge->allocations()->get();

        foreach ($allocations as $allocation) {
            $balance -= $this->money->toMinorUnits($allocation->amount);
        }

        return $balance;
    }

    public function forMember(User $member): int
    {
        $balance = 0;

        $fineTypes = [
            ChargeType::LateFee->value,
            ChargeType::Damage->value,
        ];

        foreach ($member->charges()->whereIn('type', $fineTypes)->with('allocations')->get() as $charge) {
            $balance += $this->money->toMinorUnits($charge->amount);

            foreach ($charge->allocations as $allocation) {
                $balance -= $this->money->toMinorUnits($allocation->amount);
            }
        }

        return $balance;
    }
}
