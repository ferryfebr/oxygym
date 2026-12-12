<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrainerRequest;
use App\Http\Requests\UpdateTrainerRequest;
use App\Models\Trainer;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrainerController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Trainer::class);

        return view('manage.trainers.index', [
            'trainers' => Trainer::with('user')
                ->withCount(['members as active_members_count' => fn ($query) => $query->whereNull('ended_at')])
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Trainer::class);

        return view('manage.trainers.form', [
            'trainer' => new Trainer(['is_active' => true]),
            'trainerUsers' => $this->trainerUsers(),
        ]);
    }

    public function store(StoreTrainerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $trainer = Trainer::create([
            'user_id' => $data['user_id'],
            'name' => $data['name'],
            'phone' => $data['phone'],
            'bio' => $data['bio'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        (new ActivityLogger)->log('activity', 'trainer.created', $trainer, null, $trainer->only([
            'name', 'phone', 'is_active',
        ]));

        return redirect()->route('manage.trainers.index')->with('status', 'PT berhasil ditambahkan.');
    }

    public function edit(Trainer $trainer): View
    {
        $this->authorize('update', $trainer);

        return view('manage.trainers.form', [
            'trainer' => $trainer,
            'trainerUsers' => $this->trainerUsers($trainer),
        ]);
    }

    public function update(UpdateTrainerRequest $request, Trainer $trainer): RedirectResponse
    {
        $this->authorize('update', $trainer);

        $data = $request->validated();
        $old = $trainer->only(['name', 'phone', 'bio', 'is_active']);

        $trainer->update([
            'user_id' => $data['user_id'],
            'name' => $data['name'],
            'phone' => $data['phone'],
            'bio' => $data['bio'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        (new ActivityLogger)->log('activity', 'trainer.updated', $trainer, $old, $trainer->only([
            'name', 'phone', 'bio', 'is_active',
        ]));

        return redirect()->route('manage.trainers.index')->with('status', 'Data PT diperbarui.');
    }

    public function destroy(Request $request, Trainer $trainer): RedirectResponse
    {
        $this->authorize('delete', $trainer);

        $reason = $request->validate(['reason' => ['required', 'string', 'max:255']])['reason'];
        $trainer->delete();

        (new ActivityLogger)->log('activity', 'trainer.deleted', $trainer, $trainer->only([
            'name', 'phone',
        ]), ['reason' => $reason]);

        return redirect()->route('manage.trainers.index')->with('status', 'PT dinonaktifkan.');
    }

    private function trainerUsers(?Trainer $current = null)
    {
        return User::query()
            ->where('role', 'trainer')
            ->whereNotIn('id', Trainer::withTrashed()
                ->when($current, fn ($query) => $query->where('id', '!=', $current->id))
                ->pluck('user_id'))
            ->orderBy('name')
            ->get();
    }
}
