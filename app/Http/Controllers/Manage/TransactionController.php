<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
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
            ->with(['member', 'cashier'])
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

    public function updateDate(Request $request, Transaction $transaction): RedirectResponse
    {
        abort_unless(config('features.backdate_enabled'), 404);
        $this->authorize('view', $transaction);

        $data = $request->validate([
            'paid_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        $oldPaidAt = $transaction->paid_at?->toDateTimeString();
        $newPaidAt = Carbon::parse($data['paid_at'])->setTimeFrom($transaction->paid_at ?? now());
        $transaction->update(['paid_at' => $newPaidAt]);

        (new ActivityLogger)->log('activity', 'transaction.date_updated', $transaction, [
            'paid_at' => $oldPaidAt,
        ], [
            'paid_at' => $newPaidAt->toDateTimeString(),
        ]);

        return back()->with('status', 'Tanggal transaksi berhasil diperbarui.');
    }
}
