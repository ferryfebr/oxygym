<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Transaction::class);

        $from = $request->date('from');
        $to = $request->date('to');

        $transactions = Transaction::query()
            ->with(['member', 'cashier', 'visits'])
            ->when($from, fn ($query) => $query->whereDate('paid_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('paid_at', '<=', $to))
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->latest('paid_at')
            ->paginate(25)
            ->withQueryString();

        return view('manage.transactions.index', [
            'transactions' => $transactions,
            'from' => $from,
            'to' => $to,
            'today' => Carbon::today(),
            'weekStart' => Carbon::today()->startOfWeek(),
            'monthStart' => Carbon::today()->startOfMonth(),
        ]);
    }

    public function show(Transaction $transaction): View
    {
        $this->authorize('view', $transaction);

        return view('manage.transactions.show', [
            'transaction' => $transaction->load(['items', 'member', 'cashier', 'voidedBy']),
        ]);
    }
}
