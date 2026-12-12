<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Enums\PackageType;
use App\Enums\PtSessionStatus;
use App\Models\Member;
use App\Models\Membership;
use App\Models\PtSession;
use App\Models\Trainer;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PtSessionService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function create(Trainer $trainer, Member $member, Carbon $startsAt, Carbon $endsAt, ?string $notes, User $actor): PtSession
    {
        if ($endsAt->lte($startsAt)) {
            throw new \DomainException('Waktu selesai harus setelah waktu mulai.');
        }

        $this->ensureNoOverlap($trainer, $startsAt, $endsAt);

        $membership = $this->sessionMembership($member);

        $session = PtSession::create([
            'trainer_id' => $trainer->id,
            'member_id' => $member->id,
            'membership_id' => $membership?->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => PtSessionStatus::SCHEDULED,
            'notes' => $notes,
        ]);

        $this->logger->log('activity', 'pt_session.created', $session, null, $session->only([
            'trainer_id', 'member_id', 'starts_at', 'ends_at',
        ]), $actor);

        return $session;
    }

    public function update(PtSession $session, Carbon $startsAt, Carbon $endsAt, ?string $notes, User $actor): PtSession
    {
        if ($session->status !== PtSessionStatus::SCHEDULED) {
            throw new \DomainException('Hanya sesi terjadwal yang bisa diubah.');
        }

        if ($endsAt->lte($startsAt)) {
            throw new \DomainException('Waktu selesai harus setelah waktu mulai.');
        }

        $this->ensureNoOverlap($session->trainer, $startsAt, $endsAt, $session->id);

        $old = $session->only(['starts_at', 'ends_at', 'notes']);
        $session->update(['starts_at' => $startsAt, 'ends_at' => $endsAt, 'notes' => $notes]);

        $this->logger->log('activity', 'pt_session.updated', $session, $old, $session->only([
            'starts_at', 'ends_at', 'notes',
        ]), $actor);

        return $session;
    }

    public function cancel(PtSession $session, User $actor): PtSession
    {
        if ($session->status !== PtSessionStatus::SCHEDULED) {
            throw new \DomainException('Hanya sesi terjadwal yang bisa dibatalkan.');
        }

        $session->update(['status' => PtSessionStatus::CANCELLED]);
        $this->logger->log('activity', 'pt_session.cancelled', $session, null, [
            'status' => PtSessionStatus::CANCELLED->value,
        ], $actor);

        return $session;
    }

    public function done(PtSession $session, User $actor): PtSession
    {
        return DB::transaction(function () use ($session, $actor) {
            $session = PtSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($session->status === PtSessionStatus::DONE) {
                throw new \DomainException('Sesi ini sudah ditandai selesai.');
            }

            if ($session->status !== PtSessionStatus::SCHEDULED) {
                throw new \DomainException('Hanya sesi terjadwal yang bisa diselesaikan.');
            }

            if ($session->membership_id) {
                $membership = Membership::whereKey($session->membership_id)->lockForUpdate()->first();

                if ($membership && $membership->visits_remaining !== null && $membership->visits_remaining > 0) {
                    $membership->decrement('visits_remaining');
                }
            }

            $session->update(['status' => PtSessionStatus::DONE]);

            $this->logger->log('activity', 'pt_session.done', $session, null, [
                'status' => PtSessionStatus::DONE->value,
                'membership_id' => $session->membership_id,
            ], $actor);

            return $session;
        });
    }

    private function ensureNoOverlap(Trainer $trainer, Carbon $startsAt, Carbon $endsAt, ?int $ignoreId = null): void
    {
        $overlap = PtSession::query()
            ->where('trainer_id', $trainer->id)
            ->where('status', PtSessionStatus::SCHEDULED)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($overlap) {
            throw new \DomainException('Jadwal PT tumpang tindih dengan sesi lain.');
        }
    }

    private function sessionMembership(Member $member): ?Membership
    {
        return $member->memberships()
            ->where('status', MembershipStatus::ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->where('visits_remaining', '>', 0)
            ->whereHas('package', fn ($query) => $query->where('type', PackageType::PT_SESSION))
            ->orderBy('end_date')
            ->first();
    }
}
