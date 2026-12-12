<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'OXY-'.today()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'member_id' => null,
            'guest_name' => null,
            'guest_phone' => null,
            'cashier_id' => User::factory()->cashier(),
            'shift_id' => null,
            'subtotal' => 350000,
            'discount' => 0,
            'total' => 350000,
            'payment_method' => PaymentMethod::CASH,
            'status' => TransactionStatus::PAID,
            'paid_at' => now(),
            'voided_by' => null,
            'voided_at' => null,
            'void_reason' => null,
            'note' => null,
        ];
    }

    public function void(): static
    {
        return $this->state(fn () => [
            'status' => TransactionStatus::VOID,
            'voided_at' => now(),
            'void_reason' => 'Salah input.',
        ]);
    }
}
