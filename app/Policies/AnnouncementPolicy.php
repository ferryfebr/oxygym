<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

class AnnouncementPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isManagement();
    }

    public function create(User $actor): bool
    {
        return $actor->isManagement();
    }

    public function update(User $actor, Announcement $announcement): bool
    {
        return $actor->isManagement();
    }

    public function delete(User $actor, Announcement $announcement): bool
    {
        return $actor->isManagement();
    }
}
