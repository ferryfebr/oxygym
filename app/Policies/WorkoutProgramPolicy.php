<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Models\WorkoutProgram;

class WorkoutProgramPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isManagement() || $actor->role === Role::TRAINER || $actor->role === Role::MEMBER;
    }

    public function view(User $actor, WorkoutProgram $program): bool
    {
        return $actor->isManagement()
            || $program->trainer?->user_id === $actor->id
            || $program->member?->user_id === $actor->id;
    }

    public function create(User $actor): bool
    {
        return $actor->isManagement() || $actor->role === Role::TRAINER;
    }

    public function update(User $actor, WorkoutProgram $program): bool
    {
        return $actor->isManagement() || $program->trainer?->user_id === $actor->id;
    }

    public function delete(User $actor, WorkoutProgram $program): bool
    {
        return $this->update($actor, $program);
    }
}
