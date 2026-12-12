<?php

namespace Database\Factories;

use App\Models\CashierShift;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashierShift>
 */
class CashierShiftFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cashier_id' => User::factory()->cashier(),
            'opened_at' => now(),
            'closed_at' => null,
            'opening_cash' => 500000,
            'closing_cash' => null,
            'expected_cash' => null,
            'note' => null,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'closed_at' => now(),
            'closing_cash' => 500000,
            'expected_cash' => 500000,
        ]);
    }
}
