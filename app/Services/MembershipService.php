<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Enums\PackageType;
use App\Models\Member;
use App\Models\Membership;
use App\Models\Package;
use App\Models\Transaction;
use Illuminate\Support\Carbon;

class MembershipService
{
    public function purchase(Member $member, Package $package, ?Transaction $transaction = null): Membership
    {
        return match ($package->type) {
            PackageType::DURATION => $this->purchaseDuration($member, $package, $transaction),
            PackageType::VISIT_PACK, PackageType::PT_SESSION => $this->purchaseQuota($member, $package, $transaction),
            PackageType::SINGLE_VISIT => throw new \InvalidArgumentException('Kunjungan harian bukan keanggotaan.'),
        };
    }

    public function renew(Member $member, Package $package, ?Transaction $transaction = null): Membership
    {
        if ($package->type !== PackageType::DURATION) {
            throw new \InvalidArgumentException('Perpanjangan hanya untuk paket durasi.');
        }

        return $this->purchaseDuration($member, $package, $transaction);
    }

    public function freeze(Membership $membership): Membership
    {
        if ($membership->package->type !== PackageType::DURATION) {
            throw new \InvalidArgumentException('Hanya paket durasi yang bisa di-freeze.');
        }

        if ($membership->status !== MembershipStatus::ACTIVE) {
            throw new \InvalidArgumentException('Keanggotaan tidak aktif.');
        }

        $membership->update([
            'status' => MembershipStatus::FROZEN,
            'frozen_at' => today(),
        ]);

        return $membership;
    }

    public function unfreeze(Membership $membership): Membership
    {
        if ($membership->status !== MembershipStatus::FROZEN || ! $membership->frozen_at) {
            throw new \InvalidArgumentException('Keanggotaan tidak sedang freeze.');
        }

        $days = (int) $membership->frozen_at->diffInDays(today());

        $membership->update([
            'end_date' => $membership->end_date->addDays($days),
            'status' => MembershipStatus::ACTIVE,
            'frozen_at' => null,
        ]);

        return $membership;
    }

    private function purchaseDuration(Member $member, Package $package, ?Transaction $transaction): Membership
    {
        $lastEnd = $member->memberships()
            ->whereHas('package', fn ($query) => $query->where('type', PackageType::DURATION))
            ->where('status', '!=', MembershipStatus::VOID)
            ->max('end_date');

        $start = $lastEnd
            ? today()->max(Carbon::parse($lastEnd)->addDay())
            : today();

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

    private function purchaseQuota(Member $member, Package $package, ?Transaction $transaction): Membership
    {
        return $member->memberships()->create([
            'package_id' => $package->id,
            'transaction_id' => $transaction?->id,
            'start_date' => today(),
            'end_date' => today()->addDays(($package->valid_days ?? 1) - 1),
            'visits_remaining' => $package->visit_quota,
            'status' => MembershipStatus::ACTIVE,
        ]);
    }
}
