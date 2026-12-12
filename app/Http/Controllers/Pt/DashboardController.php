<?php

namespace App\Http\Controllers\Pt;

use App\Http\Controllers\Controller;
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

        $members = $trainer->activeMembers()->get()->pluck('member');
        $upcoming = PtSession::with('member')
            ->where('trainer_id', $trainer->id)
            ->where('status', 'scheduled')
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(10)
            ->get();

        $doneThisMonth = PtSession::where('trainer_id', $trainer->id)
            ->where('status', 'done')
            ->whereBetween('starts_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
            ->count();

        return view('trainer.dashboard', [
            'trainer' => $trainer,
            'members' => $members,
            'upcoming' => $upcoming,
            'doneThisMonth' => $doneThisMonth,
        ]);
    }
}
