<?php

namespace App\Http\Controllers\Pt;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePtSessionRequest;
use App\Models\Member;
use App\Models\PtSession;
use App\Models\Trainer;
use App\Services\PtSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function __construct(private readonly PtSessionService $sessions) {}

    public function index(Request $request): View
    {
        $trainer = $this->trainer($request);
        $month = $this->month($request);
        [$start, $end] = $this->monthBounds($month);

        $sessions = PtSession::with(['member'])
            ->where('trainer_id', $trainer->id)
            ->whereBetween('starts_at', [$start, $end])
            ->orderBy('starts_at')
            ->get();

        return view('trainer.sessions.index', [
            'trainer' => $trainer,
            'sessions' => $sessions,
            'month' => $month,
            'members' => $this->boundMembers($trainer),
            'routePrefix' => 'trainer.sessions',
        ]);
    }

    public function store(StorePtSessionRequest $request): RedirectResponse
    {
        $trainer = $this->trainer($request);
        $member = $this->boundMember($request, $trainer);

        try {
            $this->sessions->create(
                $trainer,
                $member,
                Carbon::parse($request->validated('starts_at')),
                Carbon::parse($request->validated('ends_at')),
                $request->validated('notes'),
                $request->user(),
            );
        } catch (\DomainException $exception) {
            return back()->withErrors(['starts_at' => $exception->getMessage()])->withInput();
        }

        return back()->with('status', 'Sesi PT dibuat.');
    }

    public function update(StorePtSessionRequest $request, PtSession $ptSession): RedirectResponse
    {
        $this->authorize('update', $ptSession);
        $trainer = $this->trainer($request);

        if ($ptSession->trainer_id !== $trainer->id) {
            abort(404);
        }

        try {
            $this->sessions->update(
                $ptSession,
                Carbon::parse($request->validated('starts_at')),
                Carbon::parse($request->validated('ends_at')),
                $request->validated('notes'),
                $request->user(),
            );
        } catch (\DomainException $exception) {
            return back()->withErrors(['starts_at' => $exception->getMessage()])->withInput();
        }

        return back()->with('status', 'Sesi PT diperbarui.');
    }

    public function cancel(Request $request, PtSession $ptSession): RedirectResponse
    {
        $this->authorize('update', $ptSession);

        if ($ptSession->trainer_id !== $this->trainer($request)->id) {
            abort(404);
        }

        $this->sessions->cancel($ptSession, $request->user());

        return back()->with('status', 'Sesi PT dibatalkan.');
    }

    public function done(Request $request, PtSession $ptSession): RedirectResponse
    {
        $this->authorize('update', $ptSession);

        if ($ptSession->trainer_id !== $this->trainer($request)->id) {
            abort(404);
        }

        try {
            $this->sessions->done($ptSession, $request->user());
        } catch (\DomainException $exception) {
            return back()->withErrors(['session' => $exception->getMessage()]);
        }

        return back()->with('status', 'Sesi PT ditandai selesai.');
    }

    private function trainer(Request $request): Trainer
    {
        return Trainer::where('user_id', $request->user()->id)->firstOrFail();
    }

    private function boundMembers(Trainer $trainer)
    {
        return $trainer->activeMembers()->get()->pluck('member');
    }

    private function boundMember(Request $request, Trainer $trainer): Member
    {
        $member = Member::findOrFail($request->validated('member_id'));

        if (! $trainer->manages($member)) {
            abort(403, 'Member bukan binaan aktif Anda.');
        }

        return $member;
    }

    private function month(Request $request): string
    {
        $month = $request->string('month')->toString();

        return preg_match('/^\d{4}-\d{2}$/', $month) ? $month : now()->format('Y-m');
    }

    private function monthBounds(string $month): array
    {
        $start = Carbon::parse($month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return [$start, $end];
    }
}
