<?php

namespace App\Policies;

use App\Enums\PtSessionStatus;
use App\Enums\Role;
use App\Models\PtSession;
use App\Models\User;

class PtSessionPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isManagement() || $actor->role === Role::TRAINER;
    }

    public function view(User $actor, PtSession $session): bool
    {
        return $actor->isManagement()
            || $session->trainer?->user_id === $actor->id
            || $session->member?->user_id === $actor->id;
    }

    public function create(User $actor): bool
    {
        return $actor->isManagement() || $actor->role === Role::TRAINER;
    }

    public function update(User $actor, PtSession $session): bool
    {
        if ($session->status !== PtSessionStatus::SCHEDULED) {
            return false;
        }

        return $actor->isManagement() || $session->trainer?->user_id === $actor->id;
    }

    public function reschedule(User $actor, PtSession $session): bool
    {
        if ($session->status !== PtSessionStatus::SCHEDULED) {
            return false;
        }

        if ($actor->isManagement() || $session->trainer?->user_id === $actor->id) {
            return true;
        }

        return $actor->role === Role::MEMBER && $session->member?->user_id === $actor->id;
    }

    public function delete(User $actor, PtSession $session): bool
    {
        return $this->update($actor, $session);
    }
}
