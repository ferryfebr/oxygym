<?php

namespace App\Http\Controllers\Pos;

use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMemberAccountRequest;
use App\Models\Transaction;
use App\Services\ActivityLogger;
use App\Services\MemberAccountService;
use Illuminate\Http\RedirectResponse;

class MemberAccountController extends Controller
{
    public function store(StoreMemberAccountRequest $request, Transaction $transaction, MemberAccountService $accounts): RedirectResponse
    {
        $this->authorize('manageMemberAccount', $transaction);

        if ($transaction->status !== TransactionStatus::PAID) {
            return back()
                ->withErrors(['username' => 'Transaksi tidak aktif.'])
                ->withInput($request->except('password'));
        }

        $member = $transaction->member;

        if (! $member) {
            return back()
                ->withErrors(['username' => 'Transaksi ini bukan pendaftaran member baru.'])
                ->withInput($request->except('password'));
        }

        if ($member->user_id) {
            $pending = $request->session()->get('member_account_pending');

            if (($pending['member_id'] ?? null) === $member->id) {
                $request->session()->forget('member_account_pending');

                return redirect()->route('pos.index')->with('status', 'Member sudah memiliki akun login.');
            }

            return back()
                ->withErrors(['username' => 'Member ini sudah memiliki akun login.'])
                ->withInput($request->except('password'));
        }

        $user = $accounts->createForMember(
            $member,
            $request->validated('username'),
            $request->validated('password'),
        );

        $request->session()->forget('member_account_pending');

        (new ActivityLogger)->log('activity', 'member.account_created', $member, null, [
            'username' => $user->username,
            'member_id' => $member->id,
            'source' => 'pos_checkout',
            'transaction_code' => $transaction->code,
        ]);

        return redirect()->route('pos.index')->with('status', 'Username dan password member berhasil disimpan.');
    }
}
