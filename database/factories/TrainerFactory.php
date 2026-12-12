<?php

namespace Database\Factories;

use App\Models\Trainer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Trainer>
 */
class TrainerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->trainer(),
            'name' => fake()->name(),
            'phone' => '08'.fake()->numerify('##########'),
            'bio' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
