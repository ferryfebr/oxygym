<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class TransactionArchiveService
{
    public function archiveMonth(Carbon $month): string
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $relative = 'archives/transactions-'.$start->format('Y-m').'.csv';

        $transactions = Transaction::with('items')
            ->whereBetween('paid_at', [$start, $end])
            ->orderBy('paid_at')
            ->get();

        $handle = fopen('php://temp', 'w+');
        fputcsv($handle, ['Kode', 'Waktu', 'Member', 'Tamu', 'Kasir', 'Subtotal', 'Diskon', 'Total', 'Metode', 'Status', 'Alasan Void', 'Item', 'Qty', 'Harga Item', 'Total Item']);

        $rows = 0;

        foreach ($transactions as $transaction) {
            if ($transaction->items->isEmpty()) {
                fputcsv($handle, $this->row($transaction, null));
                $rows++;

                continue;
            }

            foreach ($transaction->items as $item) {
                fputcsv($handle, $this->row($transaction, $item));
                $rows++;
            }
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        Storage::disk('local')->put($relative, $content);

        if (! Storage::disk('local')->exists($relative)) {
            throw new \RuntimeException('Arsip transaksi gagal ditulis.');
        }

        $lines = substr_count(trim($content), "\n");
        $actual = $content === '' ? 0 : $lines + 1;

        if ($actual !== $rows + 1) {
            throw new \RuntimeException('Verifikasi arsip transaksi gagal.');
        }

        return $relative;
    }

    private function row(Transaction $transaction, ?TransactionItem $item): array
    {
        return array_map($this->safe(...), [
            $transaction->code,
            $transaction->paid_at->toDateTimeString(),
            $transaction->member?->name ?? '',
            $transaction->guest_name ?? '',
            $transaction->cashier?->name ?? '',
            $transaction->subtotal,
            $transaction->discount,
            $transaction->total,
            $transaction->payment_method->value,
            $transaction->status->value,
            $transaction->void_reason ?? '',
            $item?->name_snapshot ?? '',
            $item?->qty ?? '',
            $item?->price_snapshot ?? '',
            $item?->line_total ?? '',
        ]);
    }

    private function safe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@]/', $value) ? "'".$value : $value;
    }
}
