<?php

namespace App\Http\Controllers\Manage;

use App\Enums\MemberRegistrationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectMemberRegistrationRequest;
use App\Models\MemberRegistration;
use App\Services\MemberRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MemberRegistrationController extends Controller
{
    public function __construct(private readonly MemberRegistrationService $registrations) {}

    public function index(): View
    {
        $this->authorize('viewAny', MemberRegistration::class);

        return view('manage.member-registrations.index', [
            'pending' => MemberRegistration::query()
                ->where('status', MemberRegistrationStatus::PENDING)
                ->orderBy('created_at')
                ->orderBy('id')
                ->paginate(15),
            'recent' => MemberRegistration::query()
                ->with(['member', 'reviewer'])
                ->where('status', '!=', MemberRegistrationStatus::PENDING)
                ->latest('reviewed_at')
                ->limit(10)
                ->get(),
        ]);
    }

    public function approve(MemberRegistration $registration): RedirectResponse
    {
        $this->authorize('review', $registration);

        try {
            $member = $this->registrations->approve($registration, request()->user());
        } catch (\DomainException $exception) {
            return back()->withErrors(['registration' => $exception->getMessage()]);
        }

        return back()->with('status', 'Pendaftaran '.$member->name.' disetujui. Member sudah dapat login.');
    }

    public function reject(RejectMemberRegistrationRequest $request, MemberRegistration $registration): RedirectResponse
    {
        $this->authorize('review', $registration);

        try {
            $this->registrations->reject($registration, $request->user(), $request->validated('rejection_reason'));
        } catch (\DomainException $exception) {
            return back()->withErrors(['registration' => $exception->getMessage()]);
        }

        return back()->with('status', 'Pendaftaran '.$registration->name.' ditolak.');
    }
}
