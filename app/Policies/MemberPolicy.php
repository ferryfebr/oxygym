<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Member;
use App\Models\User;

class MemberPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isManagement() || $actor->role === Role::CASHIER;
    }

    public function view(User $actor, Member $member): bool
    {
        if ($actor->isManagement()) {
            return true;
        }

        if ($actor->role === Role::CASHIER) {
            return true;
        }

        if ($actor->role === Role::TRAINER) {
            return $member->activeTrainers()->where('trainers.user_id', $actor->id)->exists();
        }

        return $member->user_id === $actor->id;
    }

    public function create(User $actor): bool
    {
        return $actor->isManagement();
    }

    public function update(User $actor, Member $member): bool
    {
        return $actor->isManagement() || $actor->role === Role::CASHIER;
    }

    public function delete(User $actor, Member $member): bool
    {
        return $actor->isManagement();
    }
}
