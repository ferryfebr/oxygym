<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Enums\PackageType;
use App\Models\Member;
use App\Models\Membership;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;

class CheckInService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /**
     * @return array{visit: Visit, membership: Membership, quota_used: bool}
     */
    public function checkIn(Member $member, ?User $actor = null): array
    {
        return DB::transaction(function () use ($member, $actor) {
            // Serialisasi check-in per member agar klik ganda/permintaan paralel
            // tidak menghasilkan dua kunjungan pada hari yang sama.
            Member::whereKey($member->id)->lockForUpdate()->firstOrFail();

            $alreadyToday = Visit::query()
                ->where('member_id', $member->id)
                ->whereDate('checked_in_at', today())
                ->exists();

            if ($alreadyToday) {
                throw new \DomainException('Anda sudah check-in hari ini.');
            }

            $memberships = $member->memberships()
                ->where('status', MembershipStatus::ACTIVE)
                ->whereDate('start_date', '<=', today())
                ->whereDate('end_date', '>=', today())
                ->where(fn ($query) => $query->whereNull('visits_remaining')->orWhere('visits_remaining', '>', 0))
                ->lockForUpdate()
                ->get();

            $duration = $memberships->first(fn (Membership $membership) => $membership->package->type === PackageType::DURATION);
            $visitPack = $memberships
                ->filter(fn (Membership $membership) => $membership->package->type === PackageType::VISIT_PACK)
                ->sortBy('end_date')
                ->first();

            $membership = $duration ?? $visitPack;

            if (! $membership) {
                throw new \DomainException('Tidak ada paket aktif. Tawarkan pembelian paket di POS.');
            }

            $quotaUsed = false;

            if (! $duration && $visitPack) {
                $visitPack->decrement('visits_remaining');
                $quotaUsed = true;
            }

            $visit = Visit::create([
                'member_id' => $member->id,
                'membership_id' => $membership->id,
                'cashier_id' => null,
                'checked_in_at' => now(),
                'checked_out_at' => null,
            ]);

            $this->logger->log('activity', 'visit.checked_in', $visit, null, [
                'member_id' => $member->id,
                'membership_id' => $membership->id,
                'quota_used' => $quotaUsed,
            ], $actor);

            return ['visit' => $visit, 'membership' => $membership, 'quota_used' => $quotaUsed];
        });
    }
}
