<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Enums\PackageType;
use App\Enums\PtSessionStatus;
use App\Enums\Role;
use App\Models\Announcement;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MemberTrainer;
use App\Models\Package;
use App\Models\Promo;
use App\Models\PtSession;
use App\Models\Trainer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PtAndPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_trainer_account_and_assign_member(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $member = Member::factory()->create();

        $this->actingAs($owner)->post('/manage/trainers', [
            'name' => 'PT Baru',
            'email' => 'pt.baru@example.test',
            'username' => 'PT.Baru',
            'password' => 'ptbaru12345',
            'password_confirmation' => 'ptbaru12345',
            'phone' => '081200001111',
            'is_active' => '1',
        ])->assertRedirect('/manage/trainers');

        $trainer = Trainer::where('name', 'PT Baru')->firstOrFail();
        $trainerUser = $trainer->user;

        $this->assertNotNull($trainerUser);
        $this->assertSame('pt.baru', $trainerUser->username);
        $this->assertSame('pt.baru@example.test', $trainerUser->email);
        $this->assertSame(Role::TRAINER, $trainerUser->role);
        $this->assertTrue($trainerUser->must_change_password);
        $this->assertTrue(Hash::check('ptbaru12345', $trainerUser->password));

        $this->actingAs($owner)->post("/manage/members/{$member->id}/trainers", [
            'trainer_id' => $trainer->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('member_trainer', [
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'ended_at' => null,
        ]);
    }

    public function test_owner_can_update_trainer_account_from_trainer_page(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $trainerUser = User::factory()->trainer()->create([
            'name' => 'PT Lama',
            'username' => 'pt.lama',
            'email' => 'pt.lama@example.test',
            'password' => 'password',
        ]);
        $trainer = Trainer::factory()->state(['user_id' => $trainerUser->id])->create();

        $this->actingAs($owner)->get('/manage/trainers')
            ->assertOk()
            ->assertSee('Username')
            ->assertSee('Akun login PT');

        $this->actingAs($owner)->put("/manage/trainers/{$trainer->id}", [
            'name' => 'PT Diubah',
            'email' => 'pt.baru@example.test',
            'username' => 'PT.Baru',
            'password' => 'passwordBaru123',
            'password_confirmation' => 'passwordBaru123',
            'phone' => '081200002222',
            'is_active' => '1',
        ])->assertRedirect('/manage/trainers');

        $trainerUser->refresh();
        $this->assertSame('PT Diubah', $trainerUser->name);
        $this->assertSame('pt.baru', $trainerUser->username);
        $this->assertSame('pt.baru@example.test', $trainerUser->email);
        $this->assertTrue(Hash::check('passwordBaru123', $trainerUser->password));
        $this->assertTrue($trainerUser->must_change_password);
        $this->assertDatabaseHas('activity_logs', ['action' => 'trainer.account_updated']);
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

    public function test_pt_training_form_uses_24_hour_time_input(): void
    {
        $trainerUser = User::factory()->trainer()->create();
        $trainer = Trainer::factory()->state(['user_id' => $trainerUser->id])->create();
        $member = Member::factory()->create();
        MemberTrainer::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'started_at' => today(),
        ]);

        $this->actingAs($trainerUser)->get('/trainer/dashboard')
            ->assertOk()
            ->assertDontSee('type="time"', false)
            ->assertDontSee('training-time', false)
            ->assertSee('timePicker24', false)
            ->assertSee('time-picker__control', false)
            ->assertSee('time-picker__popover', false)
            ->assertSee('name="start_time"', false)
            ->assertSee('value="15:00"', false)
            ->assertSee('value="16:00"', false)
            ->assertSee('training-form__time', false)
            ->assertSee('Format 24 jam (00:00–23:59).');

        $this->actingAs($trainerUser)->post('/trainer/sessions', [
            'member_id' => $member->id,
            'start_time' => '23:00',
            'end_time' => '23:59',
        ])->assertSessionHasErrors('start_time');
    }

    public function test_trainer_logs_training_today_and_quota_decrements_once(): void
    {
        $trainerUser = User::factory()->trainer()->create();
        $trainer = Trainer::factory()->state(['user_id' => $trainerUser->id])->create();
        $member = Member::factory()->create(['name' => 'Member Latihan']);
        MemberTrainer::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'started_at' => today(),
        ]);
        $package = Package::factory()->ptSession(8)->create();
        $membership = Membership::create([
            'member_id' => $member->id,
            'package_id' => $package->id,
            'start_date' => today(),
            'end_date' => today()->addDays(60),
            'visits_remaining' => 8,
            'status' => MembershipStatus::ACTIVE,
        ]);

        $this->actingAs($trainerUser)->post('/trainer/sessions', [
            'member_id' => $member->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
        ])->assertRedirect();

        $session = PtSession::firstOrFail();
        $this->assertSame(PtSessionStatus::DONE, $session->status);
        $this->assertSame($membership->id, $session->membership_id);
        $this->assertSame(today()->toDateString().' 09:00', $session->starts_at->format('Y-m-d H:i'));
        $this->assertSame(7, $membership->fresh()->visits_remaining);
        $this->assertDatabaseHas('activity_logs', ['action' => 'pt_session.logged']);

        $this->actingAs($trainerUser)->post('/trainer/sessions', [
            'member_id' => $member->id,
            'start_time' => '09:30',
            'end_time' => '10:30',
        ])->assertSessionHasErrors('start_time');
        $this->assertSame(7, $membership->fresh()->visits_remaining);
        $this->assertSame(1, PtSession::count());

        $this->actingAs($trainerUser)->post('/trainer/sessions', [
            'member_id' => $member->id,
            'start_time' => '10:30',
            'end_time' => '11:30',
        ])->assertRedirect();
        $this->assertSame(6, $membership->fresh()->visits_remaining);

        $appJs = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString('slice(3, 5)', $appJs);
        $this->assertStringNotContainsString('slice(3, 2)', $appJs);
    }

    public function test_trainer_can_log_multiple_members_at_same_time(): void
    {
        $trainerUser = User::factory()->trainer()->create();
        $trainer = Trainer::factory()->state(['user_id' => $trainerUser->id])->create();
        $package = Package::factory()->ptSession(8)->create();
        $members = collect(['Member Pertama', 'Member Kedua'])->map(function (string $name) use ($trainer, $package) {
            $member = Member::factory()->create(['name' => $name]);
            MemberTrainer::create([
                'member_id' => $member->id,
                'trainer_id' => $trainer->id,
                'started_at' => today(),
            ]);
            $membership = Membership::create([
                'member_id' => $member->id,
                'package_id' => $package->id,
                'start_date' => today(),
                'end_date' => today()->addDays(60),
                'visits_remaining' => 8,
                'status' => MembershipStatus::ACTIVE,
            ]);

            return [$member, $membership];
        });

        foreach ($members as [$member]) {
            $this->actingAs($trainerUser)->post('/trainer/sessions', [
                'member_id' => $member->id,
                'start_time' => '15:00',
                'end_time' => '16:00',
            ])->assertRedirect();
        }

        $this->assertDatabaseCount('pt_sessions', 2);
        $this->assertSame(2, PtSession::whereTime('starts_at', '15:00:00')->count());

        foreach ($members as [, $membership]) {
            $this->assertSame(7, $membership->fresh()->visits_remaining);
        }
    }

    public function test_trainer_cannot_log_training_without_quota_or_for_unbound_member(): void
    {
        $trainerUser = User::factory()->trainer()->create();
        $trainer = Trainer::factory()->state(['user_id' => $trainerUser->id])->create();
        $bound = Member::factory()->create();
        $unbound = Member::factory()->create();
        MemberTrainer::create([
            'member_id' => $bound->id,
            'trainer_id' => $trainer->id,
            'started_at' => today(),
        ]);

        $this->actingAs($trainerUser)->post('/trainer/sessions', [
            'member_id' => $bound->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
        ])->assertSessionHasErrors('start_time');

        $this->actingAs($trainerUser)->post('/trainer/sessions', [
            'member_id' => $unbound->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
        ])->assertForbidden();

        $this->assertDatabaseCount('pt_sessions', 0);
    }

    public function test_member_portal_shows_pt_quota_and_whatsapp_without_payment_history(): void
    {
        $trainerUser = User::factory()->trainer()->create();
        $trainer = Trainer::factory()->state([
            'user_id' => $trainerUser->id,
            'name' => 'PT Ramah',
            'phone' => '081234567890',
        ])->create();
        $memberUser = User::factory()->member()->create();
        $member = Member::factory()->create([
            'user_id' => $memberUser->id,
            'name' => 'Member WA',
            'phone' => '081298765432',
        ]);
        MemberTrainer::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'started_at' => today(),
        ]);
        $gymPackage = Package::factory()->duration(30)->create();
        Membership::factory()->state([
            'member_id' => $member->id,
            'package_id' => $gymPackage->id,
        ])->create();
        $ptPackage = Package::factory()->ptSession(8)->create();
        Membership::create([
            'member_id' => $member->id,
            'package_id' => $ptPackage->id,
            'start_date' => today(),
            'end_date' => today()->addDays(60),
            'visits_remaining' => 8,
            'status' => MembershipStatus::ACTIVE,
        ]);
        PtSession::factory()->state([
            'trainer_id' => $trainer->id,
            'member_id' => $member->id,
            'starts_at' => today()->subDay()->setTime(9, 0),
            'ends_at' => today()->subDay()->setTime(10, 0),
            'status' => PtSessionStatus::DONE,
        ])->create();

        $this->actingAs($memberUser)->get('/member/dashboard')
            ->assertOk()
            ->assertSee('Sisa kuota pertemuan dengan PT')
            ->assertSee('8 sesi')
            ->assertSee('PT Ramah')
            ->assertSee('wa.me/6281234567890', false)
            ->assertSee('Riwayat latihan')
            ->assertSee('Riwayat latihan PT')
            ->assertSee('Check-in Sekarang')
            ->assertDontSee('Riwayat pembayaran')
            ->assertDontSee('Program latihan')
            ->assertDontSee('Grafik progres');

        $this->actingAs($trainerUser)->get('/trainer/dashboard')
            ->assertOk()
            ->assertSee('Input latihan hari ini')
            ->assertSee('Latihan hari ini')
            ->assertSee('wa.me/6281298765432', false);

        $this->actingAs($trainerUser)->get("/trainer/members/{$member->id}")
            ->assertOk()
            ->assertSee('Kuota sesi PT')
            ->assertSee('8 sesi')
            ->assertSee('wa.me/6281298765432', false);

        $this->actingAs($trainerUser)->get('/trainer/sessions')
            ->assertOk()
            ->assertSee('Kalender latihan PT')
            ->assertSee('Input latihan hari ini');
    }

    public function test_owner_can_manage_pt_packages_crud_per_trainer(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $trainer = Trainer::factory()->create(['name' => 'PT Spesial']);
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($owner)->get('/manage/trainers')
            ->assertOk()
            ->assertSee('PT Spesial')
            ->assertSee('Paket & harga PT PT Spesial')
            ->assertSee('Tambah paket PT');

        $this->actingAs($cashier)->post("/manage/trainers/{$trainer->id}/pt-packages", [
            'name' => 'Tidak Boleh',
            'visit_quota' => 1,
            'valid_days' => 30,
            'price' => 100000,
        ])->assertForbidden();

        $this->actingAs($owner)->post("/manage/trainers/{$trainer->id}/pt-packages", [
            'name' => 'Paket PT 5 Sesi',
            'visit_quota' => 5,
            'valid_days' => 30,
            'price' => 750000,
            'is_active' => '1',
        ])->assertRedirect();

        $package = Package::where('name', 'Paket PT 5 Sesi')->firstOrFail();
        $this->assertSame(PackageType::PT_SESSION, $package->type);
        $this->assertSame($trainer->id, $package->trainer_id);
        $this->assertSame(750000, $package->price);
        $this->assertDatabaseHas('activity_logs', ['action' => 'pt_package.created']);

        $this->actingAs($owner)->put("/manage/pt-packages/{$package->id}", [
            'name' => 'Paket PT 10 Sesi',
            'visit_quota' => 10,
            'valid_days' => 60,
            'price' => 1200000,
            'is_active' => '1',
        ])->assertRedirect();

        $package->refresh();
        $this->assertSame('Paket PT 10 Sesi', $package->name);
        $this->assertSame(10, $package->visit_quota);
        $this->assertSame(1200000, $package->price);
        $this->assertDatabaseHas('activity_logs', ['action' => 'pt_package.updated']);

        $this->actingAs($owner)->delete("/manage/pt-packages/{$package->id}", ['reason' => 'Tidak dijual lagi'])
            ->assertRedirect();
        $this->assertSoftDeleted('packages', ['id' => $package->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'pt_package.deleted']);
    }

    public function test_owner_trainer_page_lists_trainers_packages_and_activity_calendar_per_trainer(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $trainerUser = User::factory()->trainer()->create(['name' => 'Akun PT Satu']);
        $trainer = Trainer::factory()->state(['user_id' => $trainerUser->id, 'name' => 'PT Satu'])->create();
        $otherTrainerUser = User::factory()->trainer()->create(['name' => 'Akun PT Dua']);
        $otherTrainer = Trainer::factory()->state(['user_id' => $otherTrainerUser->id, 'name' => 'PT Dua'])->create();
        $member = Member::factory()->create(['name' => 'Member Diajar PT Satu']);
        $otherMember = Member::factory()->create(['name' => 'Member Diajar PT Dua']);
        MemberTrainer::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'started_at' => today(),
        ]);
        MemberTrainer::create([
            'member_id' => $otherMember->id,
            'trainer_id' => $otherTrainer->id,
            'started_at' => today(),
        ]);
        $package = Package::factory()->ptSession(8)->create();
        $membership = Membership::create([
            'member_id' => $member->id,
            'package_id' => $package->id,
            'start_date' => today(),
            'end_date' => today()->addDays(60),
            'visits_remaining' => 8,
            'status' => MembershipStatus::ACTIVE,
        ]);
        PtSession::factory()->state([
            'trainer_id' => $trainer->id,
            'member_id' => $member->id,
            'membership_id' => $membership->id,
            'starts_at' => today()->setTime(8, 0),
            'ends_at' => today()->setTime(9, 0),
            'status' => PtSessionStatus::DONE,
        ])->create();
        PtSession::factory()->state([
            'trainer_id' => $otherTrainer->id,
            'member_id' => $otherMember->id,
            'membership_id' => null,
            'starts_at' => today()->setTime(10, 0),
            'ends_at' => today()->setTime(11, 0),
            'status' => PtSessionStatus::DONE,
        ])->create();

        $this->actingAs($owner)->get('/manage/trainers')
            ->assertOk()
            ->assertSee('x-data="{ packagesOpen: false }"', false)
            ->assertSee('Paket PT (0)')
            ->assertSee('PT Satu')
            ->assertSee('PT Dua')
            ->assertSee('Paket & harga PT PT Satu')
            ->assertSee('Paket & harga PT PT Dua')
            ->assertSee('Tambah paket PT')
            ->assertSee('Aktivitas');

        $this->actingAs($owner)->get('/manage/trainers?activity='.$trainer->id)
            ->assertOk()
            ->assertSee('Aktivitas PT Satu')
            ->assertSee('Kalender latihan PT')
            ->assertSee('Member Diajar PT Satu')
            ->assertSee('08:00–09:00')
            ->assertDontSee('Member Diajar PT Dua')
            ->assertSee('modal--wide', false)
            ->assertSee('activityCalendar', false);

        $this->actingAs($owner)
            ->get('/manage/trainers?activity='.$trainer->id.'&month='.today()->format('Y-m').'&fragment=1')
            ->assertOk()
            ->assertSee('Member Diajar PT Satu')
            ->assertDontSee('Tambah PT');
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

    public function test_removed_program_measurement_and_old_pt_scheduling_routes_are_gone(): void
    {
        foreach ([
            'trainer.programs.store',
            'trainer.measurements.store',
            'manage.programs.store',
            'manage.programs.update',
            'manage.programs.destroy',
            'manage.members.measurements.store',
            'trainer.sessions.batch',
            'trainer.sessions.update',
            'trainer.sessions.cancel',
            'trainer.sessions.done',
            'manage.pt-sessions.store',
            'manage.pt-sessions.batch',
            'manage.pt-sessions.update',
            'manage.pt-sessions.cancel',
            'manage.pt-sessions.done',
            'member.sessions.reschedule',
            'pos.check-in',
            'manage.trainers.show',
            'manage.trainers.create',
            'manage.trainers.edit',
            'manage.pt-sessions.index',
        ] as $routeName) {
            $this->assertFalse(Route::has($routeName), "Route {$routeName} seharusnya sudah dihapus.");
        }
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

        $this->assertSame(2, Member::count() + 0);
        $this->assertNotNull($other);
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
