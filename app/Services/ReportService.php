<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Models\DailySummary;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    public function bounds(?string $from, ?string $to): array
    {
        $start = $from ? Carbon::parse($from)->startOfDay() : today()->startOfMonth();
        $end = $to ? Carbon::parse($to)->endOfDay() : today()->endOfDay();

        if ($end->lt($start)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [$start, $end];
    }

    public function dailySales(Carbon $start, Carbon $end): Collection
    {
        $summaries = DailySummary::whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->get()
            ->keyBy(fn (DailySummary $summary) => $summary->date->toDateString());

        $transactions = Transaction::query()
            ->whereBetween('paid_at', [$start, $end])
            ->get(['paid_at', 'status', 'total'])
            ->groupBy(fn (Transaction $transaction) => $transaction->paid_at->toDateString());

        $visitCounts = Visit::query()
            ->whereBetween('checked_in_at', [$start, $end])
            ->get(['checked_in_at'])
            ->groupBy(fn (Visit $visit) => $visit->checked_in_at->toDateString())
            ->map->count();

        $rows = collect();
        $cursor = $start->copy()->startOfDay();

        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $summary = $summaries->get($key);
            $dayTransactions = $transactions->get($key, collect());

            if ($summary) {
                $revenue = (int) $summary->total_revenue;
                $paidCount = (int) $summary->transaction_count;
                $voidCount = (int) $summary->void_count;
            } else {
                $revenue = (int) $dayTransactions->filter(fn (Transaction $transaction) => $transaction->status === TransactionStatus::PAID)->sum('total');
                $paidCount = $dayTransactions->filter(fn (Transaction $transaction) => $transaction->status === TransactionStatus::PAID)->count();
                $voidCount = $dayTransactions->filter(fn (Transaction $transaction) => $transaction->status === TransactionStatus::VOID)->count();
            }

            $rows->push((object) [
                'date' => $cursor->copy(),
                'revenue' => $revenue,
                'transaction_count' => $paidCount,
                'void_count' => $voidCount,
                'visit_count' => (int) ($visitCounts->get($key) ?? $summary?->visit_count ?? 0),
            ]);

            $cursor->addDay();
        }

        return $rows;
    }

    public function summary(Carbon $start, Carbon $end): array
    {
        $sales = $this->dailySales($start, $end);

        return [
            'revenue' => $sales->sum('revenue'),
            'transaction_count' => $sales->sum('transaction_count'),
            'void_count' => $sales->sum('void_count'),
            'visit_count' => $sales->sum('visit_count'),
            'new_members' => Member::whereDate('joined_at', '>=', $start->toDateString())
                ->whereDate('joined_at', '<=', $end->toDateString())
                ->count(),
            'expiring_members' => Member::expiring()->count(),
            'sales' => $sales,
        ];
    }

    public function completedTransactionsQuery(Carbon $start, Carbon $end): Builder
    {
        return Transaction::with(['member', 'cashier'])
            ->whereBetween('paid_at', [$start, $end])
            ->where('status', 'paid')
            ->latest('paid_at')
            ->orderBy('id');
    }

    public function completedTransactions(Carbon $start, Carbon $end, int $limit = 50): Collection
    {
        return $this->completedTransactionsQuery($start, $end)
            ->limit($limit)
            ->get();
    }

    public function newMembersQuery(Carbon $start, Carbon $end): Builder
    {
        return Member::whereDate('joined_at', '>=', $start->toDateString())
            ->whereDate('joined_at', '<=', $end->toDateString())
            ->orderBy('joined_at');
    }

    public function newMembers(Carbon $start, Carbon $end): Collection
    {
        return $this->newMembersQuery($start, $end)->get();
    }

    public function export(string $type, Carbon $start, Carbon $end)
    {
        return response()->streamDownload(function () use ($type, $start, $end) {
            $handle = fopen('php://output', 'w');

            match ($type) {
                'sales' => $this->writeSales($handle, $start, $end),
                'members' => $this->writeMembers($handle, $start, $end),
                'attendance' => $this->writeAttendance($handle, $start, $end),
                default => $this->writeTransactions($handle, $start, $end),
            };

            fclose($handle);
        }, "laporan-{$type}-{$start->format('Ymd')}-{$end->format('Ymd')}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function writeSales($handle, Carbon $start, Carbon $end): void
    {
        fputcsv($handle, ['Tanggal', 'Omzet', 'Transaksi Selesai', 'Void', 'Kunjungan']);

        foreach ($this->dailySales($start, $end) as $row) {
            fputcsv($handle, [
                $row->date->toDateString(),
                $row->revenue,
                $row->transaction_count,
                $row->void_count,
                $row->visit_count,
            ]);
        }
    }

    private function writeMembers($handle, Carbon $start, Carbon $end): void
    {
        fputcsv($handle, ['Kode', 'Nama', 'HP', 'Bergabung']);

        foreach ($this->newMembers($start, $end) as $member) {
            fputcsv($handle, array_map($this->safe(...), [
                $member->member_code,
                $member->name,
                $member->phone,
                $member->joined_at->toDateString(),
            ]));
        }
    }

    private function writeAttendance($handle, Carbon $start, Carbon $end): void
    {
        fputcsv($handle, ['Tanggal', 'Jumlah Kunjungan']);

        foreach ($this->dailySales($start, $end) as $row) {
            fputcsv($handle, [$row->date->toDateString(), $row->visit_count]);
        }
    }

    private function writeTransactions($handle, Carbon $start, Carbon $end): void
    {
        fputcsv($handle, ['Kode', 'Waktu', 'Pihak', 'Kasir', 'Total', 'Metode', 'Status']);

        foreach ($this->completedTransactions($start, $end, 10000) as $transaction) {
            fputcsv($handle, array_map($this->safe(...), [
                $transaction->code,
                $transaction->paid_at->toDateTimeString(),
                $transaction->member?->name ?? $transaction->guest_name ?? '-',
                $transaction->cashier->name,
                $transaction->total,
                $transaction->payment_method->value,
                $transaction->status->value,
            ]));
        }
    }

    private function safe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@]/', $value) ? "'".$value : $value;
    }
}
