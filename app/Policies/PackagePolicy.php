<?php

namespace App\Policies;

use App\Models\Package;
use App\Models\User;

class PackagePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isManagement();
    }

    public function create(User $actor): bool
    {
        return $actor->isManagement();
    }

    public function update(User $actor, Package $package): bool
    {
        return $actor->isManagement();
    }

    public function delete(User $actor, Package $package): bool
    {
        return $actor->isManagement();
    }
}
