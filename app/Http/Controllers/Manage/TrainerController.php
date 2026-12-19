<?php

namespace App\Http\Controllers\Manage;

use App\Enums\PackageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrainerRequest;
use App\Http\Requests\UpdateTrainerRequest;
use App\Models\Trainer;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class TrainerController extends Controller
{
    public function index(Request $request): View|Response
    {
        $this->authorize('viewAny', Trainer::class);

        $trainers = Trainer::with('user')
            ->withCount(['members as active_members_count' => fn ($query) => $query->whereNull('ended_at')])
            ->with(['ptPackages' => fn ($query) => $query
                ->where('type', PackageType::PT_SESSION)
                ->orderBy('price')])
            ->orderBy('name')
            ->paginate(15);

        $trainerUsersByTrainer = $trainers->getCollection()
            ->mapWithKeys(fn (Trainer $trainer) => [$trainer->id => $this->trainerUsers($trainer)]);

        $activityTrainer = null;
        $activitySessions = collect();
        $activityMonth = now()->format('Y-m');
        $activityMonthStart = null;

        if ($request->filled('activity')) {
            $activityTrainer = Trainer::with('user')->findOrFail((int) $request->query('activity'));
            $activityMonth = $this->normalizeMonth((string) $request->query('month', ''));
            $activityMonthStart = Carbon::parse($activityMonth.'-01')->startOfMonth();
            $activitySessions = $activityTrainer->ptSessions()
                ->with('member')
                ->whereBetween('starts_at', [$activityMonthStart, $activityMonthStart->copy()->endOfMonth()])
                ->orderBy('starts_at')
                ->get();

            if ($request->boolean('fragment')) {
                return response()->view('manage.trainers._activity-calendar', [
                    'activitySessions' => $activitySessions,
                    'activityMonth' => $activityMonth,
                ]);
            }
        }

        return view('manage.trainers.index', [
            'trainers' => $trainers,
            'trainerUsers' => $this->trainerUsers(),
            'trainerUsersByTrainer' => $trainerUsersByTrainer,
            'activityTrainer' => $activityTrainer,
            'activitySessions' => $activitySessions,
            'activityMonth' => $activityMonth,
            'activityMonthStart' => $activityMonthStart,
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

    private function normalizeMonth(string $value): string
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $value)) {
            return now()->format('Y-m');
        }

        try {
            $date = Carbon::createFromFormat('Y-m', $value);
        } catch (\Throwable) {
            return now()->format('Y-m');
        }

        return $date && $date->format('Y-m') === $value ? $value : now()->format('Y-m');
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
