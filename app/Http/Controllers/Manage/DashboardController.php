<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Package;
use App\Models\Transaction;
use App\Services\ReportService;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function __invoke(): View
    {
        $paid = Transaction::where('status', 'paid');
        [$chartStart, $chartEnd] = $this->reports->bounds(
            today()->subDays(13)->toDateString(),
            today()->toDateString(),
        );

        return view('manage.dashboard', [
            'memberCount' => Member::count(),
            'packageCount' => Package::where('is_active', true)->count(),
            'todayRevenue' => (clone $paid)->whereDate('paid_at', today())->sum('total'),
            'weekRevenue' => (clone $paid)->whereBetween('paid_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])->sum('total'),
            'monthRevenue' => (clone $paid)->whereBetween('paid_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])->sum('total'),
            'todayTransactions' => (clone $paid)->whereDate('paid_at', today())->count(),
            'newMembersThisMonth' => Member::whereBetween('joined_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])->count(),
            'expiringCount' => Member::expiring()->count(),
            'sales' => $this->reports->dailySales($chartStart, $chartEnd),
        ]);
    }
}
