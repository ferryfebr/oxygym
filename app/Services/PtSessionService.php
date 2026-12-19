<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Enums\PackageType;
use App\Enums\PtSessionStatus;
use App\Models\Member;
use App\Models\PtSession;
use App\Models\Trainer;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PtSessionService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function logTraining(Trainer $trainer, Member $member, Carbon $startsAt, Carbon $endsAt, User $actor): PtSession
    {
        if (! $trainer->manages($member)) {
            throw new \DomainException('Member bukan binaan aktif PT ini.');
        }

        if ($endsAt->lte($startsAt)) {
            throw new \DomainException('Jam selesai harus setelah jam mulai.');
        }

        if ($startsAt->toDateString() > today()->toDateString()) {
            throw new \DomainException('Waktu latihan tidak boleh di masa depan.');
        }

        return DB::transaction(function () use ($trainer, $member, $startsAt, $endsAt, $actor) {
            $membership = $member->memberships()
                ->where('status', MembershipStatus::ACTIVE)
                ->whereDate('start_date', '<=', today())
                ->whereDate('end_date', '>=', today())
                ->where('visits_remaining', '>', 0)
                ->whereHas('package', fn ($query) => $query->where('type', PackageType::PT_SESSION))
                ->orderBy('end_date')
                ->lockForUpdate()
                ->first();

            if (! $membership) {
                throw new \DomainException('Member tidak memiliki paket sesi PT aktif atau kuota sudah habis.');
            }

            $overlap = PtSession::query()
                ->where('member_id', $member->id)
                ->whereDate('starts_at', $startsAt->toDateString())
                ->where('status', '!=', PtSessionStatus::CANCELLED)
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)
                ->exists();

            if ($overlap) {
                throw new \DomainException('Member ini sudah memiliki catatan latihan pada jam yang tumpang tindih.');
            }

            $membership->decrement('visits_remaining');

            $session = PtSession::create([
                'trainer_id' => $trainer->id,
                'member_id' => $member->id,
                'membership_id' => $membership->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => PtSessionStatus::DONE,
                'notes' => null,
            ]);

            $this->logger->log('activity', 'pt_session.logged', $session, null, [
                'trainer_id' => $trainer->id,
                'member_id' => $member->id,
                'membership_id' => $membership->id,
                'starts_at' => $startsAt->toDateTimeString(),
                'ends_at' => $endsAt->toDateTimeString(),
            ], $actor);

            return $session;
        });
    }
}
