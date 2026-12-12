<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isManagement();
    }

    public function create(User $actor): bool
    {
        return $actor->isManagement();
    }

    public function update(User $actor, Product $product): bool
    {
        return $actor->isManagement();
    }

    public function delete(User $actor, Product $product): bool
    {
        return $actor->isManagement();
    }
}
