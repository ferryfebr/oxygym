<?php

namespace App\Http\Controllers\Pt;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Trainer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function show(Request $request, Member $member): View
    {
        $trainer = $this->trainer($request);

        if (! $trainer->manages($member)) {
            abort(404);
        }

        return view('trainer.member', [
            'trainer' => $trainer,
            'member' => $member,
            'activePtMembership' => $member->activePtMembership(),
            'sessions' => $member->ptSessions()->with('trainer')->latest('starts_at')->limit(20)->get(),
        ]);
    }

    private function trainer(Request $request): Trainer
    {
        return Trainer::where('user_id', $request->user()->id)->firstOrFail();
    }
}
