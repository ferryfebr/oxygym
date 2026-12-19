<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Member;
use App\Models\Promo;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $member = Member::where('user_id', $request->user()->id)->first();

        if (! $member) {
            return view('member.dashboard', ['member' => null]);
        }

        return view('member.dashboard', [
            'member' => $member,
            'membershipStatus' => $member->membership_status,
            'tier' => $member->tier(),
            'tierLabel' => $member->tierLabel(),
            'activeMembership' => $member->activeMembership(),
            'activePtMembership' => $member->activePtMembership(),
            'activeTrainer' => $member->activeTrainers()->first(),
            'todayVisit' => $member->visits()
                ->whereDate('checked_in_at', today())
                ->latest('checked_in_at')
                ->first(),
            'visits' => $member->visits()->with('membership.package')->latest('checked_in_at')->limit(10)->get(),
            'ptSessions' => $member->ptSessions()->with('trainer')->latest('starts_at')->limit(10)->get(),
            'promos' => Promo::where('is_active', true)
                ->where('start_date', '<=', today())
                ->where(fn ($query) => $query->whereNull('end_date')->orWhere('end_date', '>=', today()))
                ->latest('start_date')
                ->get(),
            'announcements' => Announcement::where('is_active', true)
                ->where('published_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
                ->latest('published_at')
                ->get(),
        ]);
    }
}
