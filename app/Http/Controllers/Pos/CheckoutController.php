<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\Transaction;
use App\Services\PosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(private readonly PosService $pos) {}

    public function store(CheckoutRequest $request): RedirectResponse
    {
        try {
            $transaction = $this->pos->checkout($request->validated(), $request->user());
        } catch (\DomainException $exception) {
            return back()->withErrors(['items' => $exception->getMessage()])->withInput();
        }

        return redirect()->route('pos.receipt', $transaction)
            ->with('status', 'Transaksi '.$transaction->code.' berhasil.');
    }

    public function receipt(Transaction $transaction): View
    {
        $this->authorize('view', $transaction);

        return view('pos.receipt', [
            'transaction' => $transaction->load(['items', 'member', 'cashier']),
        ]);
    }
}
