<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isManagement() || $actor->role === Role::CASHIER;
    }

    public function view(User $actor, Transaction $transaction): bool
    {
        if ($actor->isManagement()) {
            return true;
        }

        if ($actor->role === Role::CASHIER) {
            return $transaction->cashier_id === $actor->id
                && $transaction->paid_at->isToday();
        }

        return $actor->role === Role::MEMBER
            && $transaction->member?->user_id === $actor->id;
    }

    public function create(User $actor): bool
    {
        return $actor->isManagement() || $actor->role === Role::CASHIER;
    }

    public function void(User $actor, Transaction $transaction): bool
    {
        return $actor->isManagement();
    }

    public function manageMemberAccount(User $actor, Transaction $transaction): bool
    {
        return $actor->isManagement() || $transaction->cashier_id === $actor->id;
    }
}
