<?php

namespace App\Http\Controllers\Pt;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrainingRequest;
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
        $members = $this->boundMembers($trainer);
        $memberQuotas = $members->mapWithKeys(fn (Member $member) => [
            $member->id => $member->activePtMembership()?->visits_remaining,
        ])->all();

        return view('trainer.sessions.index', [
            'trainer' => $trainer,
            'sessions' => $sessions,
            'month' => $month,
            'members' => $members,
            'memberQuotas' => $memberQuotas,
            'routePrefix' => 'trainer.sessions',
        ]);
    }

    public function store(StoreTrainingRequest $request): RedirectResponse
    {
        $trainer = $this->trainer($request);
        $member = Member::findOrFail($request->validated('member_id'));

        if (! $trainer->manages($member)) {
            abort(403, 'Member bukan binaan aktif Anda.');
        }

        $today = today()->toDateString();
        $startsAt = Carbon::parse($today.' '.$request->validated('start_time'));
        $endsAt = Carbon::parse($today.' '.$request->validated('end_time'));

        try {
            $this->sessions->logTraining($trainer, $member, $startsAt, $endsAt, $request->user());
        } catch (\DomainException $exception) {
            return back()->withErrors(['start_time' => $exception->getMessage()])->withInput();
        }

        return back()->with('status', 'Latihan member berhasil dicatat.');
    }

    private function trainer(Request $request): Trainer
    {
        return Trainer::where('user_id', $request->user()->id)->firstOrFail();
    }

    private function boundMembers(Trainer $trainer)
    {
        return $trainer->activeMembers()->get()->pluck('member');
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
