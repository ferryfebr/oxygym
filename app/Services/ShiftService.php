<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\CashierShift;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ShiftService
{
    public function open(User $cashier, int $openingCash, ?string $note = null): CashierShift
    {
        return DB::transaction(function () use ($cashier, $openingCash, $note) {
            $active = CashierShift::query()
                ->whereNull('closed_at')
                ->with('cashier')
                ->lockForUpdate()
                ->latest('opened_at')
                ->first();

            if ($active) {
                if ($active->cashier_id === $cashier->id) {
                    throw new \DomainException('Shift Anda masih terbuka. Tutup shift sebelumnya.');
                }

                throw new \DomainException(
                    'Shift sedang dibuka oleh '.($active->cashier?->name ?? 'kasir lain').'. Tutup shift tersebut terlebih dahulu.'
                );
            }

            return CashierShift::create([
                'cashier_id' => $cashier->id,
                'opened_at' => now(),
                'opening_cash' => $openingCash,
                'note' => $note,
            ]);
        });
    }

    public function close(User $cashier, int $closingCash, ?string $note = null, ?int $shiftId = null): CashierShift
    {
        return DB::transaction(function () use ($cashier, $closingCash, $note, $shiftId) {
            if ($shiftId !== null) {
                $shift = CashierShift::query()
                    ->whereKey($shiftId)
                    ->whereNull('closed_at')
                    ->lockForUpdate()
                    ->first();

                if (! $shift) {
                    throw new \DomainException('Shift tidak ditemukan atau sudah ditutup.');
                }

                if ($shift->cashier_id !== $cashier->id && ! $cashier->isManagement()) {
                    throw new \DomainException('Anda tidak dapat menutup shift milik kasir lain.');
                }
            } else {
                $shift = CashierShift::query()
                    ->where('cashier_id', $cashier->id)
                    ->whereNull('closed_at')
                    ->lockForUpdate()
                    ->latest('opened_at')
                    ->first();

                if (! $shift) {
                    $active = $this->activeShift();

                    if ($active && $active->cashier_id !== $cashier->id) {
                        throw new \DomainException(
                            'Shift sedang dibuka oleh '.($active->cashier?->name ?? 'kasir lain').'.'
                        );
                    }

                    throw new \DomainException('Buka shift kasir terlebih dahulu sebelum bertransaksi.');
                }
            }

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
        });
    }

    public function activeShift(): ?CashierShift
    {
        return CashierShift::query()
            ->whereNull('closed_at')
            ->with('cashier')
            ->latest('opened_at')
            ->first();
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

    public function update(CashierShift $shift, array $data, User $actor): CashierShift
    {
        $old = $shift->only(['opening_cash', 'closing_cash', 'expected_cash', 'note']);
        $openingCash = (int) $data['opening_cash'];
        $shift->opening_cash = $openingCash;

        if ($shift->closed_at) {
            $cashPaid = Transaction::query()
                ->where('shift_id', $shift->id)
                ->where('status', 'paid')
                ->where('payment_method', PaymentMethod::CASH)
                ->sum('total');

            $shift->expected_cash = $openingCash + (int) $cashPaid;
            $shift->closing_cash = (int) $data['closing_cash'];
        } else {
            $shift->expected_cash = null;
            $shift->closing_cash = null;
        }

        if (array_key_exists('note', $data)) {
            $shift->note = $data['note'];
        }

        $shift->save();

        (new ActivityLogger)->log('activity', 'shift.updated', $shift, $old, $shift->only([
            'opening_cash', 'closing_cash', 'expected_cash', 'note',
        ]), $actor);

        return $shift;
    }
}
