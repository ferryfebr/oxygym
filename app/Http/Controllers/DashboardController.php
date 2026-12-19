<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Models\CashierShift;
use App\Models\Transaction;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ShiftService $shifts): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->role === Role::CASHIER) {
            $paidToday = Transaction::query()
                ->where('cashier_id', $user->id)
                ->where('status', TransactionStatus::PAID)
                ->whereDate('paid_at', today());

            return view('pos.dashboard', [
                'shift' => $shifts->openShift($user),
                'todayRevenue' => (int) (clone $paidToday)->sum('total'),
                'todayTransactions' => (clone $paidToday)->count(),
                'cashTotal' => (int) (clone $paidToday)->where('payment_method', PaymentMethod::CASH)->sum('total'),
                'qrisTotal' => (int) (clone $paidToday)->where('payment_method', PaymentMethod::QRIS)->sum('total'),
                'transferTotal' => (int) (clone $paidToday)->where('payment_method', PaymentMethod::TRANSFER)->sum('total'),
                'recentShifts' => CashierShift::where('cashier_id', $user->id)
                    ->latest('opened_at')
                    ->limit(5)
                    ->get(),
            ]);
        }

        return redirect()->to(match ($user->role) {
            Role::SUPER_ADMIN => route('admin.owners.index'),
            Role::OWNER => route('manage.dashboard'),
            Role::CASHIER => route('pos.index'),
            Role::TRAINER => route('trainer.dashboard'),
            Role::MEMBER => route('member.dashboard'),
        });
    }
}
