<?php

namespace App\Http\Controllers\Pt;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\PtSession;
use App\Models\Trainer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $trainer = Trainer::where('user_id', $request->user()->id)->firstOrFail();
        $search = trim($request->string('q')->toString());

        $members = $trainer->activeMembers()
            ->whereHas('member', fn ($query) => $query->search($search))
            ->get()
            ->pluck('member');
        $memberQuotas = $members->mapWithKeys(fn (Member $member) => [
            $member->id => $member->activePtMembership()?->visits_remaining,
        ])->all();
        $todaySessions = PtSession::with('member')
            ->where('trainer_id', $trainer->id)
            ->whereDate('starts_at', today())
            ->orderBy('starts_at')
            ->get();
        $doneThisMonth = PtSession::where('trainer_id', $trainer->id)
            ->whereBetween('starts_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
            ->count();

        return view('trainer.dashboard', [
            'trainer' => $trainer,
            'members' => $members,
            'memberQuotas' => $memberQuotas,
            'todaySessions' => $todaySessions,
            'doneThisMonth' => $doneThisMonth,
            'search' => $search,
        ]);
    }
}
