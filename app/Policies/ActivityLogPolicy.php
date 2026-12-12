<?php

namespace App\Policies;

use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isManagement();
    }

    public function view(User $actor, ActivityLog $log): bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->isOwner() && $log->actor_role !== 'super_admin';
    }
}
