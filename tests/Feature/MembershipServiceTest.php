<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Models\Member;
use App\Models\Membership;
use App\Models\Package;
use App\Models\User;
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

    public function test_freeze_and_unfreeze_shift_end_date_by_frozen_days(): void
    {
        $membership = Membership::factory()->state([
            'member_id' => Member::factory(),
            'start_date' => today()->subDays(10),
            'end_date' => today()->addDays(10),
        ])->create();

        $this->service->freeze($membership);

        $this->assertSame(MembershipStatus::FROZEN, $membership->status);
        $this->assertSame(today()->toDateString(), $membership->frozen_at->toDateString());

        $membership->update(['frozen_at' => today()->subDays(5)]);
        $this->service->unfreeze($membership->fresh());

        $this->assertSame(MembershipStatus::ACTIVE, $membership->fresh()->status);
        $this->assertNull($membership->fresh()->frozen_at);
        $this->assertSame(today()->addDays(15)->toDateString(), $membership->fresh()->end_date->toDateString());
    }

    public function test_owner_can_freeze_and_unfreeze_from_member_profile(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $membership = Membership::factory()->state([
            'member_id' => Member::factory(),
            'start_date' => today()->subDays(10),
            'end_date' => today()->addDays(10),
        ])->create();

        $this->actingAs($owner)->post("/manage/memberships/{$membership->id}/freeze")
            ->assertRedirect();

        $this->assertSame(MembershipStatus::FROZEN, $membership->fresh()->status);

        $membership->update(['frozen_at' => today()->subDays(5)]);

        $this->actingAs($owner)->post("/manage/memberships/{$membership->id}/unfreeze")
            ->assertRedirect();

        $this->assertSame(MembershipStatus::ACTIVE, $membership->fresh()->status);
        $this->assertSame(today()->addDays(15)->toDateString(), $membership->fresh()->end_date->toDateString());
    }

    public function test_only_duration_membership_can_be_frozen(): void
    {
        $membership = Membership::factory()->state(['member_id' => Member::factory()])->quota(5)->create();

        $this->expectException(\InvalidArgumentException::class);
        $this->service->freeze($membership);
    }
}
