<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberTrainer;
use App\Models\Trainer;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MemberTrainerController extends Controller
{
    public function store(Request $request, Member $member): RedirectResponse
    {
        $this->authorize('update', $member);

        $data = $request->validate([
            'trainer_id' => ['required', 'integer', 'exists:trainers,id'],
        ]);

        $trainer = Trainer::findOrFail($data['trainer_id']);

        $active = MemberTrainer::where('member_id', $member->id)
            ->whereNull('ended_at')
            ->exists();

        if ($active) {
            return back()->withErrors(['trainer_id' => 'Member sudah punya PT aktif. Akhiri penugasan lama dulu.']);
        }

        $assignment = MemberTrainer::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'started_at' => today(),
        ]);

        (new ActivityLogger)->log('activity', 'member_trainer.assigned', $assignment, null, [
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
        ]);

        return back()->with('status', 'PT '.$trainer->name.' ditugaskan ke member.');
    }

    public function end(Member $member, MemberTrainer $assignment): RedirectResponse
    {
        $this->authorize('update', $member);

        if ($assignment->member_id !== $member->id) {
            abort(404);
        }

        $assignment->update(['ended_at' => today()]);

        (new ActivityLogger)->log('activity', 'member_trainer.ended', $assignment, null, [
            'ended_at' => today()->toDateString(),
        ]);

        return back()->with('status', 'Penugasan PT diakhiri.');
    }
}
