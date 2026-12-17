<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Enums\PtSessionStatus;
use App\Models\Announcement;
use App\Models\BodyMeasurement;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MemberTrainer;
use App\Models\Package;
use App\Models\Promo;
use App\Models\PtSession;
use App\Models\Trainer;
use App\Models\User;
use App\Models\WorkoutProgram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PtAndPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_trainer_profile_and_assign_member(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $trainerUser = User::factory()->trainer()->create();
        $member = Member::factory()->create();

        $this->actingAs($owner)->post('/manage/trainers', [
            'user_id' => $trainerUser->id,
            'name' => 'PT Baru',
            'phone' => '081200001111',
            'is_active' => '1',
        ])->assertRedirect('/manage/trainers');

        $trainer = Trainer::where('user_id', $trainerUser->id)->firstOrFail();

        $this->actingAs($owner)->post("/manage/members/{$member->id}/trainers", [
            'trainer_id' => $trainer->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('member_trainer', [
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'ended_at' => null,
        ]);
    }

    public function test_trainer_only_sees_bound_active_members(): void
    {
        $trainerUser = User::factory()->trainer()->create();
        $trainer = Trainer::factory()->state(['user_id' => $trainerUser->id])->create();
        $bound = Member::factory()->create(['name' => 'Member Binaan']);
        $unbound = Member::factory()->create(['name' => 'Member Lain']);

        MemberTrainer::create([
            'member_id' => $bound->id,
            'trainer_id' => $trainer->id,
            'started_at' => today(),
        ]);

        $this->actingAs($trainerUser)->get('/trainer/dashboard')
            ->assertOk()
            ->assertSee('Member Binaan')
            ->assertDontSee('Member Lain');

        $this->actingAs($trainerUser)->get("/trainer/members/{$bound->id}")->assertOk();
        $this->actingAs($trainerUser)->get("/trainer/members/{$unbound->id}")->assertNotFound();
    }

    public function test_pt_session_overlap_is_rejected_and_done_decrements_quota_once(): void
    {
        $trainerUser = User::factory()->trainer()->create();
        $trainer = Trainer::factory()->state(['user_id' => $trainerUser->id])->create();
        $member = Member::factory()->create();
        MemberTrainer::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'started_at' => today(),
        ]);

        $package = Package::factory()->ptSession()->create();
        $membership = Membership::create([
            'member_id' => $member->id,
            'package_id' => $package->id,
            'start_date' => today(),
            'end_date' => today()->addDays(60),
            'visits_remaining' => 8,
            'status' => MembershipStatus::ACTIVE,
        ]);

        $start = today()->addDay()->setTime(9, 0);
        $end = today()->addDay()->setTime(10, 0);

        $this->actingAs($trainerUser)->post('/trainer/sessions', [
            'member_id' => $member->id,
            'starts_at' => $start->format('Y-m-d H:i:s'),
            'ends_at' => $end->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $session = PtSession::firstOrFail();
        $this->assertSame($membership->id, $session->membership_id);

        $this->actingAs($trainerUser)->post('/trainer/sessions', [
            'member_id' => $member->id,
            'starts_at' => $start->copy()->addMinutes(30)->format('Y-m-d H:i:s'),
            'ends_at' => $end->copy()->addMinutes(30)->format('Y-m-d H:i:s'),
        ])->assertSessionHasErrors('starts_at');

        $this->actingAs($trainerUser)->post("/trainer/sessions/{$session->id}/done")->assertRedirect();
        $this->assertSame(7, $membership->fresh()->visits_remaining);
        $this->assertSame(PtSessionStatus::DONE, $session->fresh()->status);

        $this->actingAs($trainerUser)->post("/trainer/sessions/{$session->id}/done")->assertForbidden();
        $this->assertSame(7, $membership->fresh()->visits_remaining);
    }

    public function test_trainer_manages_program_and_measurement_for_bound_member(): void
    {
        $trainerUser = User::factory()->trainer()->create();
        $trainer = Trainer::factory()->state(['user_id' => $trainerUser->id])->create();
        $member = Member::factory()->create();
        $memberUser = User::factory()->member()->create();
        $member->update(['user_id' => $memberUser->id]);
        MemberTrainer::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'started_at' => today(),
        ]);

        $this->actingAs($trainerUser)->post("/trainer/members/{$member->id}/programs", [
            'title' => 'Program Dasar',
            'content' => 'Latihan kaki dan punggung.',
            'valid_from' => today()->toDateString(),
        ])->assertRedirect();

        $this->actingAs($trainerUser)->post("/trainer/members/{$member->id}/measurements", [
            'measured_at' => today()->toDateString(),
            'weight_kg' => 72.5,
            'body_fat_pct' => 18.2,
            'waist_cm' => 82,
        ])->assertRedirect();

        WorkoutProgram::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'title' => 'Program Kedua',
            'content' => 'Kardio.',
        ]);

        $this->assertTrue($member->workoutPrograms()->where('title', 'Program Dasar')->exists());
        $this->assertDatabaseHas('body_measurements', ['member_id' => $member->id, 'weight_kg' => 72.5]);

        $this->actingAs($memberUser)->get('/member/dashboard')
            ->assertOk()
            ->assertSee('Program Dasar')
            ->assertSee('Grafik progres')
            ->assertSee('chart__line-fat');
    }

    public function test_owner_can_manage_member_workout_programs(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $trainer = Trainer::factory()->create(['name' => 'PT Owner']);
        $member = Member::factory()->create();

        $this->actingAs($owner)->post("/manage/members/{$member->id}/programs", [
            'trainer_id' => $trainer->id,
            'title' => 'Program Owner',
            'content' => 'Latihan kekuatan.',
            'valid_from' => today()->toDateString(),
        ])->assertRedirect();

        $program = WorkoutProgram::where('title', 'Program Owner')->firstOrFail();
        $this->assertSame($member->id, $program->member_id);
        $this->assertSame($trainer->id, $program->trainer_id);

        $this->actingAs($owner)->put("/manage/programs/{$program->id}", [
            'title' => 'Program Owner Diperbarui',
            'content' => 'Latihan kekuatan dan kardio.',
        ])->assertRedirect();

        $this->assertSame('Program Owner Diperbarui', $program->fresh()->title);

        $this->actingAs($owner)->delete("/manage/programs/{$program->id}")->assertRedirect();
        $this->assertDatabaseMissing('workout_programs', ['id' => $program->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'workout_program.deleted']);
    }

    public function test_trainer_can_search_bound_members_by_name_or_phone(): void
    {
        $trainerUser = User::factory()->trainer()->create();
        $trainer = Trainer::factory()->state(['user_id' => $trainerUser->id])->create();
        $budi = Member::factory()->create(['name' => 'Budi Binaan', 'phone' => '081211112222']);
        $andi = Member::factory()->create(['name' => 'Andi Binaan', 'phone' => '081233334444']);
        $unbound = Member::factory()->create(['name' => 'Budi Bukan Binaan', 'phone' => '081255556666']);

        foreach ([$budi, $andi] as $member) {
            MemberTrainer::create([
                'member_id' => $member->id,
                'trainer_id' => $trainer->id,
                'started_at' => today(),
            ]);
        }

        $this->actingAs($trainerUser)->get('/trainer/dashboard?q=Budi')
            ->assertOk()
            ->assertSee('Budi Binaan')
            ->assertDontSee('Andi Binaan')
            ->assertDontSee('Budi Bukan Binaan');

        $this->actingAs($trainerUser)->get('/trainer/dashboard?q=081233334444')
            ->assertOk()
            ->assertSee('Andi Binaan')
            ->assertDontSee('Budi Binaan');
    }

    public function test_unbound_trainer_cannot_manage_member_program(): void
    {
        $trainerUser = User::factory()->trainer()->create();
        Trainer::factory()->state(['user_id' => $trainerUser->id])->create();
        $member = Member::factory()->create();

        $this->actingAs($trainerUser)->post("/trainer/members/{$member->id}/programs", [
            'title' => 'Tidak boleh',
            'content' => 'Tes.',
        ])->assertNotFound();
    }

    public function test_member_portal_only_shows_active_promos_and_own_data(): void
    {
        $memberUser = User::factory()->member()->create();
        $member = Member::factory()->create(['name' => 'Member Portal', 'user_id' => $memberUser->id]);
        $other = Member::factory()->create(['name' => 'Member Rahasia']);

        Promo::create([
            'title' => 'Promo Aktif',
            'body' => 'Tayang sekarang.',
            'start_date' => today()->subDay(),
            'end_date' => today()->addDay(),
            'is_active' => true,
        ]);
        Promo::create([
            'title' => 'Promo Kedaluwarsa',
            'body' => 'Sudah lewat.',
            'start_date' => today()->subDays(10),
            'end_date' => today()->subDay(),
            'is_active' => true,
        ]);

        Announcement::create([
            'title' => 'Pengumuman Aktif',
            'body' => 'Info gym.',
            'published_at' => now()->subHour(),
            'is_active' => true,
            'created_by' => User::factory()->owner()->create()->id,
        ]);

        $this->actingAs($memberUser)->get('/member/dashboard')
            ->assertOk()
            ->assertSee('Member Portal')
            ->assertSee('Promo Aktif')
            ->assertDontSee('Promo Kedaluwarsa')
            ->assertSee('Pengumuman Aktif')
            ->assertDontSee('Member Rahasia');

        BodyMeasurement::create([
            'member_id' => $other->id,
            'measured_at' => today(),
            'weight_kg' => 99,
            'recorded_by' => User::factory()->owner()->create()->id,
        ]);

        $this->actingAs($memberUser)->get('/member/dashboard')->assertDontSee('99.00');
    }

    public function test_reports_page_and_csv_export_are_safe(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        Member::factory()->create([
            'name' => '=SUM(A1)',
            'joined_at' => today(),
            'phone' => '+628123456789',
        ]);

        $this->actingAs($owner)->get('/manage/reports')->assertOk()->assertSee('Omzet periode');

        $response = $this->actingAs($owner)->get('/manage/reports/export?type=members&from='.today()->toDateString().'&to='.today()->toDateString());
        $response->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=SUM(A1)", $csv);
        $this->assertStringContainsString("'+628123456789", $csv);
    }
}
