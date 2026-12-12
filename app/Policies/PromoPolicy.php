<?php

namespace App\Policies;

use App\Models\Promo;
use App\Models\User;

class PromoPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isManagement();
    }

    public function create(User $actor): bool
    {
        return $actor->isManagement();
    }

    public function update(User $actor, Promo $promo): bool
    {
        return $actor->isManagement();
    }

    public function delete(User $actor, Promo $promo): bool
    {
        return $actor->isManagement();
    }
}
