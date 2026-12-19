<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\RetentionSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = $this->account(
            'SUPERADMIN',
            Role::SUPER_ADMIN,
            true,
        );

        $owner = $this->account(
            'OWNER',
            Role::OWNER,
            false,
        );

        $this->retentionSettings();
        $this->call(MemberSeeder::class);

        $this->command?->info("Super admin: {$superAdmin->email}");
        $this->command?->info("Owner: {$owner->email}");
    }

    private function account(string $prefix, Role $role, bool $hidden): User
    {
        $name = env("{$prefix}_NAME");
        $email = env("{$prefix}_EMAIL");
        $password = env("{$prefix}_PASSWORD");

        if (! $name || ! $email || ! $password) {
            throw new RuntimeException("Isi {$prefix}_NAME, {$prefix}_EMAIL, dan {$prefix}_PASSWORD di .env.");
        }

        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'username' => User::normalizeUsername(explode('@', $email)[0]),
                'password' => $password,
                'role' => $role,
                'is_active' => true,
                'is_hidden' => $hidden,
                'must_change_password' => true,
            ],
        );
    }

    private function retentionSettings(): void
    {
        $settings = [
            ['category' => 'activity_logs', 'mode' => 'rows', 'limit_value' => 10000],
            ['category' => 'auth_logs', 'mode' => 'rows', 'limit_value' => 10000],
            ['category' => 'visits', 'mode' => 'days', 'limit_value' => 365],
            ['category' => 'transactions', 'mode' => 'months', 'limit_value' => 24],
        ];

        foreach ($settings as $setting) {
            RetentionSetting::updateOrCreate(
                ['category' => $setting['category']],
                ['mode' => $setting['mode'], 'limit_value' => $setting['limit_value'], 'is_active' => true],
            );
        }
    }
}
