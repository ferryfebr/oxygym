<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Models\Member;
use App\Models\Package;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembershipServiceTest extends TestCase
{
    use RefreshDatabase;

    private MembershipService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MembershipService;
    }

    public function test_purchase_duration_creates_active_membership(): void
    {
        $member = Member::factory()->create();
        $package = Package::factory()->duration(30)->create();

        $membership = $this->service->purchase($member, $package);

        $this->assertSame(today()->toDateString(), $membership->start_date->toDateString());
        $this->assertSame(today()->addDays(29)->toDateString(), $membership->end_date->toDateString());
        $this->assertNull($membership->visits_remaining);
        $this->assertSame(MembershipStatus::ACTIVE, $membership->status);
    }

    public function test_renew_starts_on_the_day_after_last_end_date(): void
    {
        $member = Member::factory()->create();
        $monthly = Package::factory()->duration(30)->create();
        $threeMonths = Package::factory()->duration(90)->create();

        $first = $this->service->purchase($member, $monthly);

        $renewed = $this->service->renew($member, $threeMonths);

        $this->assertSame($first->end_date->addDay()->toDateString(), $renewed->start_date->toDateString());
        $this->assertSame($renewed->start_date->addDays(89)->toDateString(), $renewed->end_date->toDateString());
    }

    public function test_purchase_visit_pack_sets_quota_and_validity(): void
    {
        $member = Member::factory()->create();
        $package = Package::factory()->visitPack(10, 60)->create();

        $membership = $this->service->purchase($member, $package);

        $this->assertSame(10, $membership->visits_remaining);
        $this->assertSame(today()->addDays(59)->toDateString(), $membership->end_date->toDateString());
    }
}
