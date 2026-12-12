<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Membership;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cashier = User::factory()->cashier()->create();
    }

    public function test_duration_membership_is_used_first_without_quota(): void
    {
        $member = Member::factory()->create();
        $duration = Membership::factory()->state(['member_id' => $member->id])->create();
        $quota = Membership::factory()->state(['member_id' => $member->id])->quota(8)->create();

        $this->checkIn($member)->assertRedirect('/pos');

        $visit = Visit::firstOrFail();
        $this->assertSame($duration->id, $visit->membership_id);
        $this->assertSame(8, $quota->fresh()->visits_remaining);
    }

    public function test_visit_pack_decrements_quota_once_per_day(): void
    {
        $member = Member::factory()->create();
        $quota = Membership::factory()->state(['member_id' => $member->id])->quota(7)->create();

        $this->checkIn($member)->assertRedirect('/pos');
        $this->assertSame(6, $quota->fresh()->visits_remaining);

        $this->checkIn($member)->assertRedirect('/pos');
        $this->assertSame(6, $quota->fresh()->visits_remaining);
        $this->assertSame(2, Visit::where('member_id', $member->id)->count());
    }

    public function test_nearest_expiry_visit_pack_is_used_first(): void
    {
        $member = Member::factory()->create();
        $later = Membership::factory()->state(['member_id' => $member->id])->quota(5, 50)->create();
        $sooner = Membership::factory()->state(['member_id' => $member->id])->quota(4, 10)->create();

        $this->checkIn($member)->assertRedirect('/pos');

        $this->assertSame(3, $sooner->fresh()->visits_remaining);
        $this->assertSame(5, $later->fresh()->visits_remaining);
        $this->assertSame($sooner->id, Visit::firstOrFail()->membership_id);
    }

    public function test_check_in_rejected_when_quota_is_exhausted(): void
    {
        $member = Member::factory()->create();
        Membership::factory()->state(['member_id' => $member->id])->exhausted()->create();

        $this->checkIn($member)->assertSessionHasErrors('member_id');
        $this->assertDatabaseCount('visits', 0);
    }

    public function test_check_in_rejected_when_quota_is_expired_even_with_remaining_visits(): void
    {
        $member = Member::factory()->create();
        Membership::factory()->state(['member_id' => $member->id])->quota(5)->state([
            'start_date' => today()->subDays(30),
            'end_date' => today()->subDay(),
        ])->create();

        $this->checkIn($member)->assertSessionHasErrors('member_id');
        $this->assertDatabaseCount('visits', 0);
    }

    public function test_frozen_membership_cannot_check_in(): void
    {
        $member = Member::factory()->create();
        Membership::factory()->state(['member_id' => $member->id])->frozen()->create();

        $this->checkIn($member)->assertSessionHasErrors('member_id');
        $this->assertDatabaseCount('visits', 0);
    }

    public function test_member_without_package_is_rejected(): void
    {
        $member = Member::factory()->create();

        $this->checkIn($member)
            ->assertSessionHasErrors(['member_id' => 'Tidak ada paket aktif. Tawarkan pembelian paket di POS.']);

        $this->assertDatabaseCount('visits', 0);
    }

    public function test_ganda_scenario_does_not_reduce_quota(): void
    {
        $member = Member::factory()->create();
        Membership::factory()->state(['member_id' => $member->id])->create();
        $quota = Membership::factory()->state(['member_id' => $member->id])->quota(8)->create();

        $this->checkIn($member)->assertRedirect('/pos');

        $this->assertSame(8, $quota->fresh()->visits_remaining);
        $this->assertDatabaseHas('activity_logs', ['action' => 'visit.checked_in']);
    }

    private function checkIn(Member $member)
    {
        return $this->actingAs($this->cashier)
            ->post("/pos/members/{$member->id}/check-in", ['member_id' => $member->id]);
    }
}
