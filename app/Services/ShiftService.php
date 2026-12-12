<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\CashierShift;
use App\Models\Transaction;
use App\Models\User;

class ShiftService
{
    public function open(User $cashier, int $openingCash, ?string $note = null): CashierShift
    {
        if ($this->openShift($cashier)) {
            throw new \DomainException('Shift Anda masih terbuka. Tutup shift sebelumnya.');
        }

        return CashierShift::create([
            'cashier_id' => $cashier->id,
            'opened_at' => now(),
            'opening_cash' => $openingCash,
            'note' => $note,
        ]);
    }

    public function close(User $cashier, int $closingCash, ?string $note = null): CashierShift
    {
        $shift = $this->requireOpen($cashier);

        $cashPaid = Transaction::query()
            ->where('shift_id', $shift->id)
            ->where('status', 'paid')
            ->where('payment_method', PaymentMethod::CASH)
            ->sum('total');

        $shift->update([
            'closed_at' => now(),
            'closing_cash' => $closingCash,
            'expected_cash' => $shift->opening_cash + $cashPaid,
            'note' => $note ?? $shift->note,
        ]);

        return $shift;
    }

    public function openShift(User $cashier): ?CashierShift
    {
        return CashierShift::query()
            ->where('cashier_id', $cashier->id)
            ->whereNull('closed_at')
            ->latest('opened_at')
            ->first();
    }

    public function requireOpen(User $cashier): CashierShift
    {
        return $this->openShift($cashier)
            ?? throw new \DomainException('Buka shift kasir terlebih dahulu sebelum bertransaksi.');
    }
}
