<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReschedulePtSessionRequest;
use App\Models\PtSession;
use App\Services\PtSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;

class SessionController extends Controller
{
    public function __construct(private readonly PtSessionService $sessions) {}

    public function reschedule(ReschedulePtSessionRequest $request, PtSession $ptSession): RedirectResponse
    {
        $this->authorize('reschedule', $ptSession);

        try {
            $this->sessions->update(
                $ptSession,
                Carbon::parse($request->validated('starts_at')),
                Carbon::parse($request->validated('ends_at')),
                $ptSession->notes,
                $request->user(),
            );
        } catch (\DomainException $exception) {
            return back()->withErrors(['starts_at' => $exception->getMessage()])->withInput();
        }

        return back()->with('status', 'Jadwal sesi PT berhasil diubah.');
    }
}
