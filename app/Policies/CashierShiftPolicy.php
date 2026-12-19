<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\CashierShift;
use App\Models\User;

class CashierShiftPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isManagement() || $actor->role === Role::CASHIER;
    }

    public function view(User $actor, CashierShift $shift): bool
    {
        return $actor->isManagement() || $shift->cashier_id === $actor->id;
    }

    public function update(User $actor, CashierShift $shift): bool
    {
        return $actor->isManagement();
    }
}
