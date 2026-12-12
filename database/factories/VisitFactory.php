<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visit>
 */
class VisitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'guest_name' => null,
            'guest_phone' => null,
            'membership_id' => null,
            'transaction_id' => null,
            'cashier_id' => User::factory()->cashier(),
            'checked_in_at' => now(),
        ];
    }

    public function guest(string $name = 'Tamu', string $phone = '081200000000'): static
    {
        return $this->state(fn () => [
            'member_id' => null,
            'guest_name' => $name,
            'guest_phone' => $phone,
        ]);
    }
}
