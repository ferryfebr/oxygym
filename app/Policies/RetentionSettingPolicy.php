<?php

namespace App\Policies;

use App\Models\RetentionSetting;
use App\Models\User;

class RetentionSettingPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isSuperAdmin();
    }

    public function update(User $actor, RetentionSetting $setting): bool
    {
        return $actor->isSuperAdmin();
    }
}
