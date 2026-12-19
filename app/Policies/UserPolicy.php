<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canListAllUsers();
    }

    public function view(User $actor, User $subject): bool
    {
        if ($actor->isSuperAdmin()) {
            return $subject->isOwner();
        }

        return $actor->isOwner() && ! $subject->is_hidden;
    }

    public function create(User $actor): bool
    {
        return $actor->canListAllUsers();
    }

    public function update(User $actor, User $subject): bool
    {
        if ($actor->isSuperAdmin()) {
            return $subject->isOwner();
        }

        return $actor->isOwner()
            && ! $subject->is_hidden
            && ! in_array($subject->role, [Role::OWNER, Role::SUPER_ADMIN], true);
    }

    public function delete(User $actor, User $subject): bool
    {
        return $this->update($actor, $subject);
    }
}
