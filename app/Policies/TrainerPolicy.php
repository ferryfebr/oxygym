<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Trainer;
use App\Models\User;

class TrainerPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isManagement();
    }

    public function view(User $actor, Trainer $trainer): bool
    {
        return $actor->isManagement()
            || ($actor->role === Role::TRAINER && $trainer->user_id === $actor->id);
    }

    public function create(User $actor): bool
    {
        return $actor->isManagement();
    }

    public function update(User $actor, Trainer $trainer): bool
    {
        return $actor->isManagement();
    }

    public function delete(User $actor, Trainer $trainer): bool
    {
        return $actor->isManagement();
    }
}
