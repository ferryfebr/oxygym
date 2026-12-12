<?php

namespace App\Enums;

enum Role: string
{
    case SUPER_ADMIN = 'super_admin';
    case OWNER = 'owner';
    case CASHIER = 'cashier';
    case TRAINER = 'trainer';
    case MEMBER = 'member';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::OWNER => 'Owner',
            self::CASHIER => 'Kasir',
            self::TRAINER => 'Personal Trainer',
            self::MEMBER => 'Member',
        };
    }

    public function isManagement(): bool
    {
        return in_array($this, [self::SUPER_ADMIN, self::OWNER], true);
    }
}
