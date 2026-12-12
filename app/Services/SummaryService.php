<?php

namespace App\Services;

use App\Models\DailySummary;
use App\Models\Transaction;
use App\Models\Visit;
use Illuminate\Support\Carbon;

class SummaryService
{
    public function generate(Carbon $date): DailySummary
    {
        $start = $date->copy()->startOfDay();
        $end = $date->copy()->endOfDay();

        $paid = Transaction::where('status', 'paid')->whereBetween('paid_at', [$start, $end]);
        $total = (int) (clone $paid)->sum('total');
        $transactionCount = (clone $paid)->count();
        $voidCount = Transaction::where('status', 'void')->whereBetween('paid_at', [$start, $end])->count();
        $visitCount = Visit::whereBetween('checked_in_at', [$start, $end])->count();

        return DailySummary::updateOrCreate(
            ['date' => $date->toDateString()],
            [
                'total_revenue' => $total,
                'transaction_count' => $transactionCount,
                'void_count' => $voidCount,
                'visit_count' => $visitCount,
            ],
        );
    }
}
