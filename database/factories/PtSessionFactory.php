<?php

namespace Database\Factories;

use App\Enums\PtSessionStatus;
use App\Models\Member;
use App\Models\PtSession;
use App\Models\Trainer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PtSession>
 */
class PtSessionFactory extends Factory
{
    public function definition(): array
    {
        $start = today()->addDays(1)->setTime(9, 0);

        return [
            'trainer_id' => Trainer::factory(),
            'member_id' => Member::factory(),
            'membership_id' => null,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHour(),
            'status' => PtSessionStatus::SCHEDULED,
            'notes' => null,
        ];
    }

    public function done(): static
    {
        return $this->state(fn () => ['status' => PtSessionStatus::DONE]);
    }
}
