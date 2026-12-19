<?php

namespace App\Services;

use App\Enums\MemberRegistrationStatus;
use App\Models\Member;
use App\Models\MemberRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MemberRegistrationService
{
    public function __construct(
        private readonly MemberAccountService $accounts,
        private readonly ActivityLogger $logger,
    ) {}

    public function register(array $data): MemberRegistration
    {
        $registration = MemberRegistration::create([
            'name' => trim((string) $data['name']),
            'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
            'age' => $data['age'] ?? null,
            'username' => User::normalizeUsername($data['username']),
            'password' => $data['password'],
            'status' => MemberRegistrationStatus::PENDING,
        ]);

        $this->logger->log('activity', 'member_registration.submitted', $registration, null, [
            'name' => $registration->name,
            'username' => $registration->username,
        ]);

        return $registration;
    }

    public function approve(MemberRegistration $registration, User $actor): Member
    {
        return DB::transaction(function () use ($registration, $actor) {
            $registration = MemberRegistration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($registration->status !== MemberRegistrationStatus::PENDING) {
                throw new \DomainException('Pendaftaran ini sudah diproses.');
            }

            $username = User::normalizeUsername($registration->username);

            if (User::withTrashed()->where('username', $username)->exists()) {
                throw new \DomainException('Username sudah digunakan akun lain. Minta calon member mendaftar ulang dengan username berbeda.');
            }

            $member = Member::create([
                'member_code' => Member::nextMemberCode(),
                'name' => $registration->name,
                'phone' => $registration->phone,
                'age' => $registration->age,
                'joined_at' => today()->toDateString(),
            ]);

            $this->accounts->createForMember($member, $username, $registration->password);

            $registration->update([
                'status' => MemberRegistrationStatus::APPROVED,
                'member_id' => $member->id,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            $this->logger->log('activity', 'member.created', $member, null, [
                'member_code' => $member->member_code,
                'name' => $member->name,
                'source' => 'self_registration',
            ], $actor);

            $this->logger->log('activity', 'member_registration.approved', $registration, [
                'status' => MemberRegistrationStatus::PENDING->value,
            ], [
                'status' => MemberRegistrationStatus::APPROVED->value,
                'member_id' => $member->id,
                'username' => $username,
            ], $actor);

            return $member->fresh('user');
        });
    }

    public function reject(MemberRegistration $registration, User $actor, string $reason): void
    {
        DB::transaction(function () use ($registration, $actor, $reason) {
            $registration = MemberRegistration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($registration->status !== MemberRegistrationStatus::PENDING) {
                throw new \DomainException('Pendaftaran ini sudah diproses.');
            }

            $registration->update([
                'status' => MemberRegistrationStatus::REJECTED,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $this->logger->log('activity', 'member_registration.rejected', $registration, [
                'status' => MemberRegistrationStatus::PENDING->value,
            ], [
                'status' => MemberRegistrationStatus::REJECTED->value,
                'reason' => $reason,
            ], $actor);
        });
    }
}
