<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateMemberRequest;
use App\Http\Requests\UpdateReminderTemplateRequest;
use App\Models\Member;
use App\Models\Trainer;
use App\Models\Visit;
use App\Services\ActivityLogger;
use App\Services\MemberAccountService;
use App\Services\WhatsAppReminderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function __construct(
        private readonly MemberAccountService $accounts,
        private readonly WhatsAppReminderService $whatsappReminders,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Member::class);

        $status = $request->string('status')->toString();
        $search = $request->string('search')->toString();

        $members = Member::query()
            ->withExists(['visits as is_training_today' => fn ($query) => $query->currentlyActive()])
            ->search($search)
            ->when($status && in_array($status, ['active', 'expiring', 'expired', 'not_member'], true),
                fn ($query) => $status === 'not_member' ? $query->notMember() : $query->{$status}())
            ->orderByDesc('is_training_today')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('manage.members.index', [
            'members' => $members,
            'status' => $status,
            'activeTodayIds' => Visit::query()
                ->currentlyActive()
                ->pluck('member_id')
                ->unique()
                ->all(),
            'statusCounts' => [
                'active' => Member::active()->count(),
                'expiring' => Member::expiring()->count(),
                'expired' => Member::expired()->count(),
                'not_member' => Member::notMember()->count(),
            ],
        ]);
    }

    public function show(Member $member): View
    {
        $this->authorize('view', $member);

        $monthStart = today()->startOfMonth()->subMonths(11);
        $visitsByMonth = $member->visits()
            ->where('checked_in_at', '>=', $monthStart)
            ->get(['checked_in_at'])
            ->groupBy(fn (Visit $visit) => $visit->checked_in_at->format('Y-m'))
            ->map->count();
        $trainingsByMonth = $member->ptSessions()
            ->where('starts_at', '>=', $monthStart)
            ->get(['starts_at'])
            ->groupBy(fn ($session) => $session->starts_at->format('Y-m'))
            ->map->count();
        $monthlyActivity = collect(range(11, 0))->map(function (int $offset) use ($visitsByMonth, $trainingsByMonth) {
            $month = today()->startOfMonth()->subMonths($offset);
            $key = $month->format('Y-m');
            $visits = (int) ($visitsByMonth[$key] ?? 0);
            $trainings = (int) ($trainingsByMonth[$key] ?? 0);

            return (object) [
                'month' => $month,
                'visits' => $visits,
                'pt_sessions' => $trainings,
                'total' => $visits + $trainings,
            ];
        });

        return view('manage.members.show', [
            'member' => $member,
            'portalUser' => $member->user,
            'membershipStatus' => $member->membership_status,
            'tier' => $member->tier(),
            'tierLabel' => $member->tierLabel(),
            'activeMembership' => $member->activeMembership(),
            'activePtMembership' => $member->activePtMembership(),
            'todayVisit' => $member->visits()->currentlyActive()->latest('checked_in_at')->first(),
            'memberships' => $member->memberships()->with('package')->latest('end_date')->get(),
            'transactions' => $member->transactions()->where('status', 'paid')->latest('paid_at')->limit(20)->get(),
            'visits' => $member->visits()->latest('checked_in_at')->limit(20)->get(),
            'ptSessions' => $member->ptSessions()->with('trainer')->latest('starts_at')->limit(20)->get(),
            'assignment' => $member->trainers()->whereNull('member_trainer.ended_at')->first(),
            'trainers' => Trainer::where('is_active', true)->orderBy('name')->get(),
            'monthlyActivity' => $monthlyActivity,
            'reminderTemplate' => $this->whatsappReminders->template(),
            'whatsappDraft' => $this->whatsappReminders->draftFor($member),
        ]);
    }

    public function edit(Member $member): View
    {
        $this->authorize('update', $member);

        return view('manage.members.form', [
            'member' => $member,
            'portalUser' => $member->user,
        ]);
    }

    public function update(UpdateMemberRequest $request, Member $member): RedirectResponse
    {
        $this->authorize('update', $member);

        $data = $request->validated();
        $old = $member->only(['name', 'phone', 'age', 'user_id', 'joined_at']);

        $member->fill([
            'name' => $data['name'],
            'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
            'age' => $data['age'] ?? null,
            'note' => $data['note'] ?? null,
            'joined_at' => $data['joined_at'],
        ])->save();

        (new ActivityLogger)->log('activity', 'member.updated', $member, $old, $member->only([
            'name', 'phone', 'age', 'user_id', 'joined_at',
        ]));

        $portalUser = $member->user;

        if ($request->user()->isOwner()) {
            $username = $data['username'] ?? null;
            $password = $data['password'] ?? null;

            if ($portalUser) {
                $oldUsername = $portalUser->username;
                $credentialsChanged = $this->accounts->updateForMember($member, $portalUser, $username, $password);

                if ($credentialsChanged) {
                    (new ActivityLogger)->log('activity', 'member.account_updated', $member, [
                        'username' => $oldUsername,
                    ], [
                        'username' => $portalUser->username,
                        'password_changed' => ! empty($password),
                    ]);
                }
            } elseif ($username !== null && ! empty($password)) {
                $createdUser = $this->accounts->createForMember($member, $username, $password);

                if (($request->session()->get('member_account_pending.member_id')) === $member->id) {
                    $request->session()->forget('member_account_pending');
                }

                (new ActivityLogger)->log('activity', 'member.account_created', $member, null, [
                    'username' => $createdUser->username,
                    'member_id' => $member->id,
                ]);
            }
        } elseif ($portalUser && $portalUser->name !== $member->name) {
            $portalUser->update(['name' => $member->name]);
        }

        return redirect()->route('manage.members.show', $member)->with('status', 'Member diperbarui.');
    }

    public function updateReminderTemplate(UpdateReminderTemplateRequest $request): RedirectResponse
    {
        $this->whatsappReminders->saveTemplate(
            trim($request->validated('whatsapp_reminder_template')),
            $request->user(),
        );

        return back()->with('status', 'Template WhatsApp pengingat berhasil disimpan.');
    }

    public function destroy(Request $request, Member $member): RedirectResponse
    {
        $this->authorize('delete', $member);

        $reason = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ])['reason'];

        $member->delete();

        (new ActivityLogger)->log('activity', 'member.deleted', $member, $member->only([
            'member_code', 'name', 'phone',
        ]), ['reason' => $reason]);

        return redirect()->route('manage.members.index')->with('status', 'Member dihapus dari daftar.');
    }
}
