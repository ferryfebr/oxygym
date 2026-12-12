<?php

namespace Database\Factories;

use App\Enums\MembershipStatus;
use App\Models\Member;
use App\Models\Membership;
use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Membership>
 */
class MembershipFactory extends Factory
{
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'package_id' => Package::factory()->duration(),
            'start_date' => today(),
            'end_date' => today()->addDays(29),
            'visits_remaining' => null,
            'frozen_at' => null,
            'status' => MembershipStatus::ACTIVE,
        ];
    }

    public function expiringIn(int $days): static
    {
        return $this->state(fn () => [
            'package_id' => Package::factory()->duration(),
            'start_date' => today()->subDays(10),
            'end_date' => today()->addDays($days),
            'visits_remaining' => null,
            'status' => MembershipStatus::ACTIVE,
        ]);
    }

    public function quota(int $remaining, int $validDays = 60): static
    {
        return $this->state(fn () => [
            'package_id' => Package::factory()->visitPack(),
            'start_date' => today(),
            'end_date' => today()->addDays($validDays - 1),
            'visits_remaining' => $remaining,
            'status' => MembershipStatus::ACTIVE,
        ]);
    }

    public function exhausted(): static
    {
        return $this->quota(0);
    }

    public function frozen(): static
    {
        return $this->state(fn () => [
            'package_id' => Package::factory()->duration(),
            'status' => MembershipStatus::FROZEN,
            'frozen_at' => today(),
            'visits_remaining' => null,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'package_id' => Package::factory()->duration(),
            'start_date' => today()->subDays(40),
            'end_date' => today()->subDays(10),
            'visits_remaining' => null,
            'status' => MembershipStatus::ACTIVE,
        ]);
    }
}
