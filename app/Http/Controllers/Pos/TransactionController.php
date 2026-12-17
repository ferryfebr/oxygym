<?php

namespace App\Http\Controllers\Pos;

use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\VoidTransactionRequest;
use App\Models\Transaction;
use App\Services\PosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isCashier = $user->role === Role::CASHIER;

        $transactions = Transaction::query()
            ->with(['member', 'cashier', 'visits'])
            ->when($isCashier, fn ($query) => $query
                ->where('cashier_id', $user->id)
                ->whereDate('paid_at', today()))
            ->when(! $isCashier && $request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->latest('paid_at')
            ->paginate(20)
            ->withQueryString();

        $todayRevenue = $isCashier
            ? (int) Transaction::query()
                ->where('cashier_id', $user->id)
                ->where('status', TransactionStatus::PAID)
                ->whereDate('paid_at', today())
                ->sum('total')
            : null;

        return view('pos.transactions.index', [
            'transactions' => $transactions,
            'isCashier' => $isCashier,
            'todayRevenue' => $todayRevenue,
        ]);
    }

    public function show(Transaction $transaction): View
    {
        $this->authorize('view', $transaction);

        return view('pos.transactions.show', [
            'transaction' => $transaction->load(['items', 'member', 'cashier', 'voidedBy']),
        ]);
    }

    public function void(VoidTransactionRequest $request, Transaction $transaction, PosService $pos): RedirectResponse
    {
        $this->authorize('void', $transaction);

        try {
            $pos->void($transaction, $request->user(), $request->validated('reason'));
        } catch (\DomainException $exception) {
            return back()->withErrors(['reason' => $exception->getMessage()]);
        }

        return back()->with('status', 'Transaksi '.$transaction->code.' di-void.');
    }
}
