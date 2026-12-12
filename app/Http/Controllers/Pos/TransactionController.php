<?php

namespace App\Http\Controllers\Pos;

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

        $transactions = Transaction::query()
            ->with(['member', 'cashier', 'visits'])
            ->when($user->isManagement(), fn ($query) => $query)
            ->when(! $user->isManagement(), fn ($query) => $query
                ->where('cashier_id', $user->id)
                ->whereDate('paid_at', today()))
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->latest('paid_at')
            ->paginate(20)
            ->withQueryString();

        return view('pos.transactions.index', compact('transactions'));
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
