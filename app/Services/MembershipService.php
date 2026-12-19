<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Enums\PackageType;
use App\Models\Member;
use App\Models\Membership;
use App\Models\Package;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MembershipService
{
    public function purchase(Member $member, Package $package, ?Transaction $transaction = null, ?Carbon $effectiveDate = null): Membership
    {
        return DB::transaction(fn () => match ($package->type) {
            PackageType::DURATION => $this->purchaseDuration($member, $package, $transaction, $effectiveDate),
            PackageType::VISIT_PACK, PackageType::PT_SESSION => $this->purchaseQuota($member, $package, $transaction, $effectiveDate),
            PackageType::SINGLE_VISIT => throw new \InvalidArgumentException('Kunjungan harian bukan keanggotaan.'),
        });
    }

    public function renew(Member $member, Package $package, ?Transaction $transaction = null, ?Carbon $effectiveDate = null): Membership
    {
        if ($package->type !== PackageType::DURATION) {
            throw new \InvalidArgumentException('Perpanjangan hanya untuk paket durasi.');
        }

        return DB::transaction(fn () => $this->purchaseDuration($member, $package, $transaction, $effectiveDate));
    }

    private function purchaseDuration(Member $member, Package $package, ?Transaction $transaction, ?Carbon $effectiveDate = null): Membership
    {
        $baseDate = ($effectiveDate ?? today())->copy()->startOfDay();

        $lastEnd = $member->memberships()
            ->whereHas('package', fn ($query) => $query->withTrashed()->where('type', PackageType::DURATION))
            ->where('status', '!=', MembershipStatus::VOID)
            ->lockForUpdate()
            ->pluck('end_date')
            ->max();

        $start = $lastEnd
            ? $baseDate->max(Carbon::parse($lastEnd)->addDay())
            : $baseDate;

        $end = $start->copy()->addDays($package->duration_days - 1);

        return $member->memberships()->create([
            'package_id' => $package->id,
            'transaction_id' => $transaction?->id,
            'start_date' => $start,
            'end_date' => $end,
            'visits_remaining' => null,
            'status' => MembershipStatus::ACTIVE,
        ]);
    }

    private function purchaseQuota(Member $member, Package $package, ?Transaction $transaction, ?Carbon $effectiveDate = null): Membership
    {
        $baseDate = ($effectiveDate ?? today())->copy()->startOfDay();

        return $member->memberships()->create([
            'package_id' => $package->id,
            'transaction_id' => $transaction?->id,
            'start_date' => $baseDate,
            'end_date' => $baseDate->copy()->addDays(($package->valid_days ?? 1) - 1),
            'visits_remaining' => $package->visit_quota,
            'status' => MembershipStatus::ACTIVE,
        ]);
    }
}
