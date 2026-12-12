<?php

namespace Database\Factories;

use App\Enums\PackageType;
use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Paket '.fake()->word(),
            'type' => PackageType::DURATION,
            'duration_days' => 30,
            'visit_quota' => null,
            'valid_days' => null,
            'price' => 350000,
            'is_active' => true,
        ];
    }

    public function duration(int $days = 30): static
    {
        return $this->state(fn () => [
            'type' => PackageType::DURATION,
            'duration_days' => $days,
            'visit_quota' => null,
            'valid_days' => null,
        ]);
    }

    public function visitPack(int $quota = 10, int $validDays = 60): static
    {
        return $this->state(fn () => [
            'type' => PackageType::VISIT_PACK,
            'duration_days' => null,
            'visit_quota' => $quota,
            'valid_days' => $validDays,
        ]);
    }

    public function singleVisit(): static
    {
        return $this->state(fn () => [
            'type' => PackageType::SINGLE_VISIT,
            'duration_days' => null,
            'visit_quota' => 1,
            'valid_days' => null,
            'price' => 30000,
        ]);
    }

    public function ptSession(int $quota = 8): static
    {
        return $this->state(fn () => [
            'type' => PackageType::PT_SESSION,
            'duration_days' => null,
            'visit_quota' => $quota,
            'valid_days' => 60,
            'price' => 800000,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
