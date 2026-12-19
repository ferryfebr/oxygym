<?php

namespace App\Http\Controllers\Manage;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Transaction;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function __invoke(Request $request): View
    {
        $fromInput = $this->normalizeDate($request->string('from')->toString());
        $toInput = $this->normalizeDate($request->string('to')->toString());
        [$start, $end] = $this->reports->bounds($fromInput, $toInput);

        if ($start->diffInDays($end) > 366) {
            $start = $end->copy()->subDays(366)->startOfDay();
        }

        $paid = Transaction::query()
            ->where('status', TransactionStatus::PAID)
            ->whereBetween('paid_at', [$start, $end]);
        $revenue = (int) (clone $paid)->sum('total');
        $transactionCount = (clone $paid)->count();
        $averageRevenue = $transactionCount > 0 ? (int) round($revenue / $transactionCount) : 0;

        $paymentTotals = DB::table('transactions')
            ->where('status', TransactionStatus::PAID->value)
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('payment_method, SUM(total) as revenue, COUNT(*) as transaction_count')
            ->groupBy('payment_method')
            ->get()
            ->keyBy('payment_method');

        $paymentBreakdown = collect(PaymentMethod::cases())->map(function (PaymentMethod $method) use ($paymentTotals, $revenue) {
            $row = $paymentTotals->get($method->value);
            $methodRevenue = (int) ($row->revenue ?? 0);
            $count = (int) ($row->transaction_count ?? 0);

            return [
                'method' => $method,
                'label' => $method->label(),
                'revenue' => $methodRevenue,
                'transactions' => $count,
                'share' => $revenue > 0 ? round(($methodRevenue / $revenue) * 100, 1) : 0,
            ];
        });

        return view('manage.dashboard', [
            'from' => $start,
            'to' => $end,
            'hasFilter' => $fromInput !== null || $toInput !== null,
            'memberCount' => Member::count(),
            'newMembersInPeriod' => Member::whereDate('joined_at', '>=', $start->toDateString())
                ->whereDate('joined_at', '<=', $end->toDateString())
                ->count(),
            'expiringCount' => Member::expiring()->count(),
            'revenue' => $revenue,
            'transactionCount' => $transactionCount,
            'averageRevenue' => $averageRevenue,
            'paymentBreakdown' => $paymentBreakdown,
        ]);
    }

    private function normalizeDate(string $value): ?string
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        return $date && $date->format('Y-m-d') === $value ? $date->toDateString() : null;
    }
}
