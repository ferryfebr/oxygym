<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\BodyMeasurement;
use App\Models\User;

class BodyMeasurementPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isManagement() || $actor->role === Role::TRAINER || $actor->role === Role::MEMBER;
    }

    public function view(User $actor, BodyMeasurement $measurement): bool
    {
        return $actor->isManagement()
            || $actor->role === Role::TRAINER
            || $measurement->member?->user_id === $actor->id;
    }

    public function create(User $actor): bool
    {
        return $actor->isManagement() || $actor->role === Role::TRAINER;
    }

    public function update(User $actor, BodyMeasurement $measurement): bool
    {
        return $actor->isManagement();
    }

    public function delete(User $actor, BodyMeasurement $measurement): bool
    {
        return $actor->isManagement();
    }
}
