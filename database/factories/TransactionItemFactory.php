<?php

namespace Database\Factories;

use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransactionItem>
 */
class TransactionItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'transaction_id' => Transaction::factory(),
            'item_type' => 'package',
            'item_id' => 1,
            'name_snapshot' => 'Paket Bulanan',
            'price_snapshot' => 350000,
            'qty' => 1,
            'line_total' => 350000,
        ];
    }
}
