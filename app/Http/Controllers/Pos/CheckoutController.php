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
        $data = $request->validated();

        if (! config('features.backdate_enabled') || ! $request->user()->isManagement()) {
            unset($data['transaction_date']);
        }

        try {
            $transaction = $this->pos->checkout($data, $request->user());
        } catch (\DomainException $exception) {
            return back()->withErrors(['items' => $exception->getMessage()])->withInput();
        }

        $success = [
            'transaction_id' => $transaction->id,
            'code' => $transaction->code,
            'total' => $transaction->total,
            'payment_method' => $transaction->payment_method->label(),
        ];

        $createdMember = $transaction->relationLoaded('createdMember')
            ? $transaction->getRelation('createdMember')
            : null;

        if ($createdMember) {
            $success['new_member_id'] = $createdMember->id;
            $success['new_member_name'] = $createdMember->name;

            $request->session()->put('member_account_pending', [
                'transaction_id' => $transaction->id,
                'member_id' => $createdMember->id,
                'member_name' => $createdMember->name,
            ]);
        }

        return redirect()->route('pos.index')->with('checkout_success', $success);
    }
}
