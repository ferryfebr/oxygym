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

        $activeMembership = $member->activeMembership();

        return view('member.dashboard', [
            'member' => $member,
            'membershipStatus' => $member->membership_status,
            'activeMembership' => $activeMembership,
            'payments' => $member->transactions()->where('status', 'paid')->latest('paid_at')->limit(10)->get(),
            'visits' => $member->visits()->latest('checked_in_at')->limit(10)->get(),
            'sessions' => $member->ptSessions()
                ->with('trainer')
                ->where('status', 'scheduled')
                ->where('starts_at', '>=', now())
                ->orderBy('starts_at')
                ->limit(10)
                ->get(),
            'programs' => $member->workoutPrograms()->with('trainer')->latest()->limit(5)->get(),
            'measurements' => $member->bodyMeasurements()->get(),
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
