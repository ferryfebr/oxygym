<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'member_code' => fake()->unique()->numerify('OXY-#####'),
            'name' => fake()->name(),
            'phone' => '08'.fake()->numerify('##########'),
            'birth_date' => fake()->optional()->date(),
            'joined_at' => today(),
        ];
    }
}
