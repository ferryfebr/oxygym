<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Services\ActivityLogger;
use App\Services\MembershipService;
use Illuminate\Http\RedirectResponse;

class MembershipController extends Controller
{
    public function __construct(private readonly MembershipService $memberships) {}

    public function freeze(Membership $membership): RedirectResponse
    {
        $this->authorize('update', $membership->member);

        $old = $membership->only(['status', 'frozen_at', 'end_date']);
        $this->memberships->freeze($membership);

        (new ActivityLogger)->log('activity', 'membership.frozen', $membership, $old, $membership->only([
            'status', 'frozen_at', 'end_date',
        ]));

        return back()->with('status', 'Keanggotaan di-freeze.');
    }

    public function unfreeze(Membership $membership): RedirectResponse
    {
        $this->authorize('update', $membership->member);

        $old = $membership->only(['status', 'frozen_at', 'end_date']);
        $this->memberships->unfreeze($membership);

        (new ActivityLogger)->log('activity', 'membership.unfrozen', $membership, $old, $membership->only([
            'status', 'frozen_at', 'end_date',
        ]));

        return back()->with('status', 'Freeze dilepas dan tanggal berakhir diperbarui.');
    }
}
