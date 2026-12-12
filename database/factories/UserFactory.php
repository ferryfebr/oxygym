<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role' => Role::CASHIER,
            'is_active' => true,
            'is_hidden' => false,
            'must_change_password' => false,
            'remember_token' => Str::random(10),
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => [
            'role' => Role::SUPER_ADMIN,
            'is_hidden' => true,
            'must_change_password' => true,
        ]);
    }

    public function owner(): static
    {
        return $this->state(fn () => [
            'role' => Role::OWNER,
            'must_change_password' => true,
        ]);
    }

    public function cashier(): static
    {
        return $this->state(fn () => ['role' => Role::CASHIER]);
    }

    public function trainer(): static
    {
        return $this->state(fn () => ['role' => Role::TRAINER]);
    }

    public function member(): static
    {
        return $this->state(fn () => ['role' => Role::MEMBER]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn () => ['must_change_password' => true]);
    }
}
