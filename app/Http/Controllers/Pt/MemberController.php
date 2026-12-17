<?php

namespace App\Http\Controllers\Pt;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBodyMeasurementRequest;
use App\Http\Requests\StoreWorkoutProgramRequest;
use App\Models\BodyMeasurement;
use App\Models\Member;
use App\Models\Trainer;
use App\Models\WorkoutProgram;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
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
            'programs' => $member->workoutPrograms()->latest()->get(),
            'measurements' => $member->bodyMeasurements()->get(),
            'sessions' => $member->ptSessions()->with('trainer')->latest('starts_at')->limit(20)->get(),
        ]);
    }

    public function storeProgram(StoreWorkoutProgramRequest $request, Member $member): RedirectResponse
    {
        $this->authorize('create', WorkoutProgram::class);

        $trainer = $this->trainer($request);

        if (! $trainer->manages($member)) {
            abort(404);
        }

        $program = $member->workoutPrograms()->create([
            'trainer_id' => $trainer->id,
            'title' => $request->validated('title'),
            'content' => $request->validated('content'),
            'valid_from' => $request->validated('valid_from'),
        ]);

        (new ActivityLogger)->log('activity', 'workout_program.created', $program, null, [
            'member_id' => $member->id,
            'title' => $program->title,
        ]);

        return back()->with('status', 'Program latihan disimpan.');
    }

    public function updateProgram(StoreWorkoutProgramRequest $request, WorkoutProgram $program): RedirectResponse
    {
        $this->authorize('update', $program);
        $trainer = $this->trainer($request);

        if ($program->trainer_id !== $trainer->id) {
            abort(404);
        }

        $old = $program->only(['title', 'content', 'valid_from']);
        $program->update($request->validated());

        (new ActivityLogger)->log('activity', 'workout_program.updated', $program, $old, $program->only([
            'title', 'content', 'valid_from',
        ]));

        return back()->with('status', 'Program latihan diperbarui.');
    }

    public function destroyProgram(Request $request, WorkoutProgram $program): RedirectResponse
    {
        $this->authorize('delete', $program);
        $trainer = $this->trainer($request);

        if ($program->trainer_id !== $trainer->id) {
            abort(404);
        }

        $program->delete();
        (new ActivityLogger)->log('activity', 'workout_program.deleted', $program, null, [
            'title' => $program->title,
        ]);

        return back()->with('status', 'Program latihan dihapus.');
    }

    public function storeMeasurement(StoreBodyMeasurementRequest $request, Member $member): RedirectResponse
    {
        $this->authorize('create', BodyMeasurement::class);

        $trainer = $this->trainer($request);

        if (! $trainer->manages($member)) {
            abort(404);
        }

        $measurement = $member->bodyMeasurements()->create([
            'measured_at' => $request->validated('measured_at'),
            'weight_kg' => $request->validated('weight_kg'),
            'body_fat_pct' => $request->validated('body_fat_pct'),
            'waist_cm' => $request->validated('waist_cm'),
            'notes' => $request->validated('notes'),
            'recorded_by' => $request->user()->id,
        ]);

        (new ActivityLogger)->log('activity', 'body_measurement.created', $measurement, null, [
            'member_id' => $member->id,
            'measured_at' => $measurement->measured_at->toDateString(),
        ]);

        return back()->with('status', 'Data tubuh disimpan.');
    }

    private function trainer(Request $request): Trainer
    {
        return Trainer::where('user_id', $request->user()->id)->firstOrFail();
    }
}
