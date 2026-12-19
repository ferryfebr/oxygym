<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Membership;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    public function test_member_self_check_in_uses_duration_without_quota(): void
    {
        $member = Member::factory()->create();
        $duration = Membership::factory()->state(['member_id' => $member->id])->create();
        $quota = Membership::factory()->state(['member_id' => $member->id])->quota(8)->create();

        $this->checkIn($member)->assertRedirect('/member/dashboard');

        $visit = Visit::firstOrFail();
        $this->assertSame($duration->id, $visit->membership_id);
        $this->assertNull($visit->cashier_id);
        $this->assertNull($visit->checked_out_at);
        $this->assertSame(8, $quota->fresh()->visits_remaining);
        $this->assertDatabaseHas('activity_logs', ['action' => 'visit.checked_in']);
    }

    public function test_visit_pack_decrements_quota_once_per_check_in(): void
    {
        $member = Member::factory()->create();
        $quota = Membership::factory()->state(['member_id' => $member->id])->quota(7)->create();

        $this->checkIn($member)->assertRedirect('/member/dashboard');
        $this->assertSame(6, $quota->fresh()->visits_remaining);

        $this->checkIn($member)
            ->assertSessionHasErrors(['member_id' => 'Anda sudah check-in hari ini.']);
        $this->assertSame(6, $quota->fresh()->visits_remaining);
        $this->assertSame(1, Visit::where('member_id', $member->id)->count());
    }

    public function test_nearest_expiry_visit_pack_is_used_first(): void
    {
        $member = Member::factory()->create();
        $later = Membership::factory()->state(['member_id' => $member->id])->quota(5, 50)->create();
        $sooner = Membership::factory()->state(['member_id' => $member->id])->quota(4, 10)->create();

        $this->checkIn($member)->assertRedirect('/member/dashboard');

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

    public function test_member_without_package_is_rejected(): void
    {
        $member = Member::factory()->create();

        $this->checkIn($member)
            ->assertSessionHasErrors(['member_id' => 'Tidak ada paket aktif. Tawarkan pembelian paket di POS.']);

        $this->assertDatabaseCount('visits', 0);
    }

    public function test_auto_checkout_command_closes_open_visits_at_23_wita(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 10:00:00', config('app.timezone')));

        $member = Member::factory()->create();
        Membership::factory()->state(['member_id' => $member->id])->create();
        $this->checkIn($member)->assertRedirect('/member/dashboard');

        $visit = Visit::firstOrFail();
        $this->assertNull($visit->checked_out_at);

        $this->travelTo(Carbon::parse('2026-12-18 22:59:00', config('app.timezone')));
        $this->artisan('visits:auto-checkout')->assertSuccessful();
        $this->assertNull($visit->fresh()->checked_out_at);

        $this->travelTo(Carbon::parse('2026-12-18 23:00:00', config('app.timezone')));
        $this->artisan('visits:auto-checkout')->assertSuccessful();

        $visit->refresh();
        $this->assertSame('2026-12-18 23:00:00', $visit->checked_out_at?->format('Y-m-d H:i:s'));
        $this->assertFalse($member->fresh()->hasActiveCheckInToday());
    }

    private function checkIn(Member $member)
    {
        if (! $member->user_id) {
            $member->update(['user_id' => User::factory()->member()->create()->id]);
        }

        return $this->actingAs($member->user)->post('/member/check-in');
    }
}
