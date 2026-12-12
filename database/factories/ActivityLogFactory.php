<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->cashier(),
            'actor_role' => 'cashier',
            'category' => 'activity',
            'action' => 'demo.activity',
            'subject_type' => null,
            'subject_id' => null,
            'old_values' => null,
            'new_values' => ['demo' => true],
            'ip' => '127.0.0.1',
            'created_at' => now(),
        ];
    }

    public function auth(): static
    {
        return $this->state(fn () => ['category' => 'auth', 'action' => 'auth.login']);
    }

    public function bySuperAdmin(): static
    {
        return $this->state(fn () => [
            'actor_role' => 'super_admin',
            'user_id' => User::factory()->superAdmin(),
        ]);
    }
}
