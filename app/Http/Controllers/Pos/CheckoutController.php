<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Services\PosService;
use Illuminate\Http\RedirectResponse;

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

        return redirect()->route('pos.index')->with('checkout_success', [
            'code' => $transaction->code,
            'total' => $transaction->total,
            'payment_method' => $transaction->payment_method->label(),
        ]);
    }
}
