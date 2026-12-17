<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWorkoutProgramRequest;
use App\Models\Member;
use App\Models\Trainer;
use App\Models\WorkoutProgram;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkoutProgramController extends Controller
{
    public function store(StoreWorkoutProgramRequest $request, Member $member): RedirectResponse
    {
        $this->authorize('create', WorkoutProgram::class);
        $this->authorize('update', $member);

        $data = $request->validated();
        $trainerData = $request->validate([
            'trainer_id' => ['required', 'integer', Rule::exists('trainers', 'id')->whereNull('deleted_at')],
        ]);
        $trainer = Trainer::whereKey($trainerData['trainer_id'])->where('is_active', true)->firstOrFail();

        $program = $member->workoutPrograms()->create([
            'trainer_id' => $trainer->id,
            'title' => $data['title'],
            'content' => $data['content'],
            'valid_from' => $data['valid_from'] ?? null,
        ]);

        (new ActivityLogger)->log('activity', 'workout_program.created', $program, null, [
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'title' => $program->title,
        ]);

        return back()->with('status', 'Program latihan disimpan.');
    }

    public function update(StoreWorkoutProgramRequest $request, WorkoutProgram $program): RedirectResponse
    {
        $this->authorize('update', $program);

        $old = $program->only(['title', 'content', 'valid_from']);
        $program->update($request->validated());

        (new ActivityLogger)->log('activity', 'workout_program.updated', $program, $old, $program->only([
            'title', 'content', 'valid_from',
        ]));

        return back()->with('status', 'Program latihan diperbarui.');
    }

    public function destroy(Request $request, WorkoutProgram $program): RedirectResponse
    {
        $this->authorize('delete', $program);

        $old = $program->only(['member_id', 'trainer_id', 'title']);
        $program->delete();

        (new ActivityLogger)->log('activity', 'workout_program.deleted', $program, $old);

        return back()->with('status', 'Program latihan dihapus.');
    }
}
