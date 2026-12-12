<?php

namespace App\Http\Controllers\Manage;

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

class PtSessionController extends Controller
{
    public function __construct(private readonly PtSessionService $sessions) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', PtSession::class);

        $month = $this->month($request);
        [$start, $end] = $this->monthBounds($month);

        $sessions = PtSession::with(['trainer', 'member'])
            ->whereBetween('starts_at', [$start, $end])
            ->orderBy('starts_at')
            ->get();

        return view('manage.pt-sessions.index', [
            'sessions' => $sessions,
            'month' => $month,
            'trainers' => Trainer::where('is_active', true)->orderBy('name')->get(),
            'members' => Member::orderBy('name')->get(),
            'routePrefix' => 'manage.pt-sessions',
        ]);
    }

    public function store(StorePtSessionRequest $request): RedirectResponse
    {
        $this->authorize('create', PtSession::class);

        $data = $request->validated();
        $trainer = Trainer::findOrFail($data['trainer_id']);
        $member = Member::findOrFail($data['member_id']);

        try {
            $this->sessions->create(
                $trainer,
                $member,
                Carbon::parse($data['starts_at']),
                Carbon::parse($data['ends_at']),
                $data['notes'] ?? null,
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

        $data = $request->validated();

        try {
            $this->sessions->update(
                $ptSession,
                Carbon::parse($data['starts_at']),
                Carbon::parse($data['ends_at']),
                $data['notes'] ?? null,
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
        $this->sessions->cancel($ptSession, $request->user());

        return back()->with('status', 'Sesi PT dibatalkan.');
    }

    public function done(Request $request, PtSession $ptSession): RedirectResponse
    {
        $this->authorize('update', $ptSession);

        try {
            $this->sessions->done($ptSession, $request->user());
        } catch (\DomainException $exception) {
            return back()->withErrors(['session' => $exception->getMessage()]);
        }

        return back()->with('status', 'Sesi PT ditandai selesai.');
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
