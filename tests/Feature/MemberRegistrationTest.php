<?php

namespace Tests\Feature;

use App\Enums\MemberRegistrationStatus;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\MemberRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_register_with_required_phone_and_optional_age(): void
    {
        $this->get('/daftar')
            ->assertOk()
            ->assertSee('Daftar Member')
            ->assertSee('Nomor HP')
            ->assertDontSee('Nomor HP (opsional)')
            ->assertSee('Umur (opsional)')
            ->assertSee('Username akun')
            ->assertSee('Username tidak boleh sama dengan akun lain.')
            ->assertDontSee('Huruf kecil, angka, titik, garis bawah, atau tanda hubung.')
            ->assertDontSee('autocomplete="new-password"', false)
            ->assertSee('autocomplete="off"', false);

        $this->post('/daftar', [
            'name' => 'Calon Member',
            'username' => 'CALON.MEMBER',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('member_registrations', 0);

        $this->post('/daftar', [
            'name' => 'Calon Member',
            'phone' => '081234567890',
            'username' => 'CALON.MEMBER',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/daftar')->assertSessionHas('status');

        $registration = MemberRegistration::firstOrFail();

        $this->assertSame('Calon Member', $registration->name);
        $this->assertSame('calon.member', $registration->username);
        $this->assertSame('081234567890', $registration->phone);
        $this->assertNull($registration->age);
        $this->assertSame(MemberRegistrationStatus::PENDING, $registration->status);
        $this->assertTrue(Hash::check('rahasia123', $registration->password));
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('members', 0);
        $this->assertDatabaseHas('activity_logs', ['action' => 'member_registration.submitted']);

        $this->post('/daftar', [
            'name' => 'Calon Member Lain',
            'phone' => '081234567891',
            'username' => 'calon.member',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('username');
    }

    public function test_registration_accepts_phone_and_age_and_validates_duplicates_and_password(): void
    {
        User::factory()->member()->create(['username' => 'sudah.dipakai']);
        MemberRegistration::create([
            'name' => 'Menunggu',
            'username' => 'masih.menunggu',
            'password' => 'rahasia123',
            'status' => MemberRegistrationStatus::PENDING,
        ]);

        $this->post('/daftar', [
            'name' => 'Calon Baru',
            'phone' => '081234567890',
            'age' => 27,
            'username' => 'calon.baru',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/daftar');

        $registration = MemberRegistration::where('username', 'calon.baru')->firstOrFail();
        $this->assertSame('081234567890', $registration->phone);
        $this->assertSame(27, $registration->age);

        foreach (['sudah.dipakai', 'masih.menunggu'] as $username) {
            $this->post('/daftar', [
                'name' => 'Duplikat',
                'username' => $username,
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])->assertSessionHasErrors('username');
        }

        $this->post('/daftar', [
            'name' => 'Umur Salah',
            'age' => 150,
            'username' => 'umur.salah',
            'password' => 'rahasia123',
            'password_confirmation' => 'beda12345',
        ])->assertSessionHasErrors(['age', 'password']);

        $this->assertDatabaseMissing('member_registrations', ['username' => 'umur.salah']);
    }

    public function test_login_page_links_to_member_registration(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Daftar Member Baru')
            ->assertSee(route('register'), false);
    }

    public function test_approval_page_uses_secret_path_and_only_owner_or_cashier_can_access(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create();
        $others = [
            User::factory()->trainer()->create(),
            User::factory()->member()->create(),
            User::factory()->superAdmin()->create(['must_change_password' => false]),
        ];

        $path = '/'.trim((string) config('members.approval_path'), '/');
        $this->assertSame('/member-approval', $path);

        $this->get($path)->assertRedirect('/login');

        foreach ([$owner, $cashier] as $actor) {
            $this->actingAs($actor)->get($path)
                ->assertOk()
                ->assertSee('Pendaftaran Member')
                ->assertSee('Menunggu Persetujuan');
        }

        foreach ($others as $actor) {
            $this->actingAs($actor)->get($path)->assertForbidden();
        }

        $this->actingAs($owner)->get('/manage/member-registrations')->assertNotFound();
    }

    public function test_cashier_can_approve_registration_and_member_can_login(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create();
        $registration = MemberRegistration::create([
            'name' => 'Member Disetujui',
            'phone' => '081234567890',
            'age' => 25,
            'username' => 'member.disetujui',
            'password' => 'rahasia123',
            'status' => MemberRegistrationStatus::PENDING,
        ]);

        $this->actingAs($cashier)->get('/member-approval')
            ->assertOk()
            ->assertSee('Member Disetujui')
            ->assertSee('member.disetujui');

        $this->actingAs($cashier)
            ->post("/member-approval/{$registration->id}/approve")
            ->assertRedirect();

        $registration->refresh();
        $this->assertSame(MemberRegistrationStatus::APPROVED, $registration->status);
        $this->assertNotNull($registration->member_id);
        $this->assertSame($cashier->id, $registration->reviewed_by);
        $this->assertNotNull($registration->reviewed_at);

        $member = Member::with('user')->findOrFail($registration->member_id);
        $this->assertSame('Member Disetujui', $member->name);
        $this->assertSame('081234567890', $member->phone);
        $this->assertSame(25, $member->age);
        $this->assertSame('not_member', $member->membership_status);
        $this->assertSame('not_member', $member->tier());
        $this->assertSame('BELUM MEMBER', $member->tierLabel());
        $this->assertNotNull($member->user_id);

        $user = $member->user;
        $this->assertSame(Role::MEMBER, $user->role);
        $this->assertSame('member.disetujui', $user->username);
        $this->assertTrue($user->is_active);
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'member_registration.approved']);
        $this->assertStringNotContainsString('rahasia123', json_encode(
            ActivityLog::where('action', 'member_registration.approved')->firstOrFail()->new_values
        ));

        $this->actingAs($cashier)
            ->post("/member-approval/{$registration->id}/approve")
            ->assertSessionHasErrors('registration');
        $this->assertDatabaseCount('members', 1);
        $this->assertDatabaseCount('users', 3);

        $this->post('/logout');
        $this->post('/login', [
            'email' => 'member.disetujui',
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->actingAs($user)->get('/member/dashboard')
            ->assertOk()
            ->assertSee('BELUM MEMBER')
            ->assertSee('Anda belum terdaftar sebagai member aktif.')
            ->assertDontSee('Check-in Sekarang');
    }

    public function test_approval_fails_if_username_became_taken(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $registration = MemberRegistration::create([
            'name' => 'Calon Bentrok',
            'username' => 'username.bentrok',
            'password' => 'rahasia123',
            'status' => MemberRegistrationStatus::PENDING,
        ]);
        User::factory()->create(['username' => 'username.bentrok']);

        $this->actingAs($owner)
            ->post("/member-approval/{$registration->id}/approve")
            ->assertSessionHasErrors('registration');

        $this->assertSame(MemberRegistrationStatus::PENDING, $registration->fresh()->status);
        $this->assertNull($registration->fresh()->member_id);
        $this->assertDatabaseCount('members', 0);
    }

    public function test_cashier_can_reject_registration_with_reason(): void
    {
        $cashier = User::factory()->cashier()->create();
        $registration = MemberRegistration::create([
            'name' => 'Calon Ditolak',
            'username' => 'calon.ditolak',
            'password' => 'rahasia123',
            'status' => MemberRegistrationStatus::PENDING,
        ]);

        $this->actingAs($cashier)
            ->post("/member-approval/{$registration->id}/reject", [])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($cashier)
            ->post("/member-approval/{$registration->id}/reject", [
                'rejection_reason' => 'Data tidak sesuai.',
            ])->assertRedirect();

        $registration->refresh();
        $this->assertSame(MemberRegistrationStatus::REJECTED, $registration->status);
        $this->assertSame('Data tidak sesuai.', $registration->rejection_reason);
        $this->assertSame($cashier->id, $registration->reviewed_by);
        $this->assertDatabaseCount('members', 0);
        $this->assertDatabaseHas('activity_logs', ['action' => 'member_registration.rejected']);

        $this->actingAs($cashier)
            ->post("/member-approval/{$registration->id}/approve")
            ->assertSessionHasErrors('registration');
    }
}
