<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\MemberRegistration;
use App\Models\User;

class MemberRegistrationPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isManagement() || $actor->role === Role::CASHIER;
    }

    public function review(User $actor, MemberRegistration $registration): bool
    {
        return $actor->isManagement() || $actor->role === Role::CASHIER;
    }
}
