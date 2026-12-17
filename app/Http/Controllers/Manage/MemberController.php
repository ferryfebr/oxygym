<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Models\Member;
use App\Models\Trainer;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function __construct(private readonly ImageService $images) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Member::class);

        $status = $request->string('status')->toString();
        $search = $request->string('search')->toString();

        $members = Member::query()
            ->search($search)
            ->when($status && in_array($status, ['active', 'expiring', 'expired', 'inactive'], true),
                fn ($query) => $query->{$status}())
            ->latest('joined_at')
            ->paginate(15)
            ->withQueryString();

        return view('manage.members.index', [
            'members' => $members,
            'status' => $status,
            'statusCounts' => [
                'active' => Member::active()->count(),
                'expiring' => Member::expiring()->count(),
                'expired' => Member::expired()->count(),
                'inactive' => Member::inactive()->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Member::class);

        return view('manage.members.form', [
            'member' => new Member(['joined_at' => today()]),
            'portalUsers' => $this->portalUsers(),
        ]);
    }

    public function store(StoreMemberRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $photo = $request->file('photo');

        $member = Member::create([
            'user_id' => $data['user_id'] ?? null,
            'member_code' => Member::nextMemberCode(),
            'name' => $data['name'],
            'phone' => $data['phone'],
            'birth_date' => $data['birth_date'] ?? null,
            'photo_path' => $photo ? $this->images->store($photo) : null,
            'note' => $data['note'] ?? null,
            'joined_at' => $data['joined_at'],
        ]);

        (new ActivityLogger)->log('activity', 'member.created', $member, null, $member->only([
            'member_code', 'name', 'phone', 'joined_at',
        ]));

        return redirect()->route('manage.members.show', $member)->with('status', 'Member berhasil ditambahkan.');
    }

    public function show(Member $member): View
    {
        $this->authorize('view', $member);

        return view('manage.members.show', [
            'member' => $member,
            'membershipStatus' => $member->membership_status,
            'activeMembership' => $member->activeMembership(),
            'memberships' => $member->memberships()->with('package')->latest('end_date')->get(),
            'transactions' => $member->transactions()->where('status', 'paid')->latest('paid_at')->limit(20)->get(),
            'visits' => $member->visits()->latest('checked_in_at')->limit(20)->get(),
            'assignment' => $member->trainers()->whereNull('member_trainer.ended_at')->first(),
            'trainers' => Trainer::where('is_active', true)->orderBy('name')->get(),
            'measurements' => $member->bodyMeasurements()->latest('measured_at')->limit(12)->get(),
            'programs' => $member->workoutPrograms()->with('trainer')->latest()->get(),
        ]);
    }

    public function edit(Member $member): View
    {
        $this->authorize('update', $member);

        return view('manage.members.form', [
            'member' => $member,
            'portalUsers' => $this->portalUsers($member),
        ]);
    }

    public function update(UpdateMemberRequest $request, Member $member): RedirectResponse
    {
        $this->authorize('update', $member);

        $data = $request->validated();
        $old = $member->only(['name', 'phone', 'birth_date', 'user_id', 'joined_at']);
        $photo = $request->file('photo');
        $oldPhoto = $member->photo_path;

        if ($photo) {
            $member->photo_path = $this->images->store($photo);
        }

        $member->fill([
            'user_id' => $data['user_id'] ?? null,
            'name' => $data['name'],
            'phone' => $data['phone'],
            'birth_date' => $data['birth_date'] ?? null,
            'note' => $data['note'] ?? null,
            'joined_at' => $data['joined_at'],
        ])->save();

        if ($photo && $oldPhoto) {
            $this->images->delete($oldPhoto);
        }

        (new ActivityLogger)->log('activity', 'member.updated', $member, $old, $member->only([
            'name', 'phone', 'birth_date', 'user_id', 'joined_at',
        ]));

        return redirect()->route('manage.members.show', $member)->with('status', 'Member diperbarui.');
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

    private function portalUsers(?Member $current = null)
    {
        $usedUserIds = Member::query()
            ->whereNotNull('user_id')
            ->when($current?->user_id, fn ($query) => $query->where('id', '!=', $current->id))
            ->pluck('user_id');

        return User::query()
            ->where('role', 'member')
            ->whereNotIn('id', $usedUserIds)
            ->orderBy('name')
            ->get();
    }
}
