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
    public function checkIn(Member $member, User $cashier): array
    {
        return DB::transaction(function () use ($member, $cashier) {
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

            $alreadyToday = Visit::query()
                ->where('member_id', $member->id)
                ->whereDate('checked_in_at', today())
                ->exists();

            $quotaUsed = false;

            if (! $alreadyToday && ! $duration && $visitPack) {
                $visitPack->decrement('visits_remaining');
                $quotaUsed = true;
            }

            $visit = Visit::create([
                'member_id' => $member->id,
                'membership_id' => $membership->id,
                'cashier_id' => $cashier->id,
                'checked_in_at' => now(),
            ]);

            $this->logger->log('activity', 'visit.checked_in', $visit, null, [
                'member_id' => $member->id,
                'membership_id' => $membership->id,
                'quota_used' => $quotaUsed,
            ]);

            return ['visit' => $visit, 'membership' => $membership, 'quota_used' => $quotaUsed];
        });
    }
}
