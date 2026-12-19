<?php

namespace App\Http\Controllers\Manage;

use App\Enums\PackageType;
use App\Enums\Role;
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
use Illuminate\Support\Facades\DB;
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
            'activityTrainer' => $activityTrainer,
            'activitySessions' => $activitySessions,
            'activityMonth' => $activityMonth,
            'activityMonthStart' => $activityMonthStart,
        ]);
    }

    public function store(StoreTrainerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $isActive = $request->boolean('is_active');

        $trainer = DB::transaction(function () use ($data, $isActive) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => Role::TRAINER,
                'is_active' => $isActive,
                'is_hidden' => false,
                'must_change_password' => true,
            ]);

            return Trainer::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'bio' => $data['bio'] ?? null,
                'is_active' => $isActive,
            ]);
        });

        (new ActivityLogger)->log('activity', 'trainer.created', $trainer, null, $trainer->only([
            'name', 'phone', 'is_active',
        ]));

        return redirect()->route('manage.trainers.index')->with('status', 'PT berhasil ditambahkan.');
    }

    public function update(UpdateTrainerRequest $request, Trainer $trainer): RedirectResponse
    {
        $this->authorize('update', $trainer);

        $data = $request->validated();
        $isActive = $request->boolean('is_active');
        $old = $trainer->only(['name', 'phone', 'bio', 'is_active']);
        $oldUsername = $trainer->user?->username;
        $credentialsChanged = false;

        DB::transaction(function () use ($trainer, $data, $isActive, &$credentialsChanged) {
            $user = $trainer->user;

            if ($user) {
                if ($user->username !== $data['username']
                    || $user->email !== $data['email']
                    || ! empty($data['password'])) {
                    $credentialsChanged = true;
                }

                $user->fill([
                    'name' => $data['name'],
                    'username' => $data['username'],
                    'email' => $data['email'],
                    'role' => Role::TRAINER,
                    'is_active' => $isActive,
                    'is_hidden' => false,
                ]);

                if (! empty($data['password'])) {
                    $user->password = $data['password'];
                    $user->must_change_password = true;
                }

                $user->save();
            } else {
                $user = User::create([
                    'name' => $data['name'],
                    'username' => $data['username'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'role' => Role::TRAINER,
                    'is_active' => $isActive,
                    'is_hidden' => false,
                    'must_change_password' => true,
                ]);
                $credentialsChanged = true;
            }

            $trainer->update([
                'user_id' => $user->id,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'bio' => $data['bio'] ?? null,
                'is_active' => $isActive,
            ]);
        });

        (new ActivityLogger)->log('activity', 'trainer.updated', $trainer, $old, $trainer->only([
            'name', 'phone', 'bio', 'is_active',
        ]));

        if ($credentialsChanged) {
            (new ActivityLogger)->log('activity', 'trainer.account_updated', $trainer, [
                'username' => $oldUsername,
            ], [
                'username' => $trainer->user?->username,
                'email' => $trainer->user?->email,
                'password_changed' => ! empty($data['password']),
            ]);
        }

        return redirect()->route('manage.trainers.index')->with('status', 'Data PT diperbarui.');
    }

    public function destroy(Request $request, Trainer $trainer): RedirectResponse
    {
        $this->authorize('delete', $trainer);

        $reason = $request->validate(['reason' => ['required', 'string', 'max:255']])['reason'];

        DB::transaction(function () use ($trainer) {
            $trainer->delete();
            $trainer->user?->update(['is_active' => false]);
        });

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
}
