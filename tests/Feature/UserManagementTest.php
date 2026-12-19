<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_does_not_see_or_access_super_admin(): void
    {
        $superAdmin = User::factory()->superAdmin()->create([
            'must_change_password' => false,
            'email' => 'superadmin@example.test',
        ]);
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create(['email' => 'kasir@example.test']);
        $trainer = User::factory()->trainer()->create(['email' => 'pt@example.test']);
        $member = User::factory()->member()->create(['email' => 'member@example.test']);

        $this->actingAs($owner)->get('/manage/users')
            ->assertOk()
            ->assertDontSee($superAdmin->email)
            ->assertDontSee($trainer->email)
            ->assertDontSee($member->email)
            ->assertSee($cashier->email);

        $this->actingAs($owner)->get("/manage/users/{$superAdmin->id}/edit")
            ->assertNotFound();
        $this->actingAs($owner)->get("/manage/users/{$trainer->id}/edit")
            ->assertNotFound();
        $this->actingAs($owner)->get("/manage/users/{$member->id}/edit")
            ->assertNotFound();

        $this->actingAs($owner)->delete("/manage/users/{$superAdmin->id}", ['reason' => 'tes'])
            ->assertNotFound();
    }

    public function test_super_admin_only_sees_and_manages_owner_accounts(): void
    {
        $superAdmin = User::factory()->superAdmin()->create([
            'must_change_password' => false,
            'email' => 'superadmin@example.test',
        ]);
        $otherSuper = User::factory()->superAdmin()->create([
            'must_change_password' => false,
            'email' => 'supersatu@example.test',
        ]);
        $owner = User::factory()->owner()->create([
            'must_change_password' => false,
            'email' => 'owner@example.test',
        ]);
        $cashier = User::factory()->cashier()->create(['email' => 'kasir@example.test']);

        $this->actingAs($superAdmin)->get('/admin/owners')
            ->assertOk()
            ->assertSee('Akun Owner')
            ->assertSee($owner->email)
            ->assertDontSee($otherSuper->email)
            ->assertDontSee($cashier->email);

        $this->actingAs($superAdmin)->get("/admin/owners/{$owner->id}/edit")
            ->assertOk()
            ->assertSee($owner->email);

        $this->actingAs($superAdmin)->get("/admin/owners/{$otherSuper->id}/edit")->assertNotFound();
        $this->actingAs($superAdmin)->get("/admin/owners/{$cashier->id}/edit")->assertNotFound();

        $this->actingAs($superAdmin)->put("/admin/owners/{$cashier->id}", [
            'name' => $cashier->name,
            'email' => $cashier->email,
            'is_active' => '1',
        ])->assertNotFound();

        $this->actingAs($superAdmin)->delete("/admin/owners/{$cashier->id}", ['reason' => 'tes'])->assertNotFound();
        $this->actingAs($superAdmin)->delete("/admin/owners/{$superAdmin->id}", ['reason' => 'tes'])->assertNotFound();
    }

    public function test_super_admin_dashboard_redirects_to_owner_accounts(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);

        $this->actingAs($superAdmin)->get('/dashboard')->assertRedirect('/admin/owners');
    }

    public function test_super_admin_cannot_access_management_or_pos_routes(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);

        foreach ([
            '/manage/dashboard',
            '/manage/users',
            '/manage/members',
            '/manage/transactions',
            '/manage/activity-logs',
            '/pos',
            '/pos/shifts',
            '/pos/transactions',
        ] as $url) {
            $this->actingAs($superAdmin)->get($url)->assertForbidden();
        }
    }

    public function test_non_super_admin_roles_cannot_manage_owner_accounts(): void
    {
        $targetOwner = User::factory()->owner()->create(['must_change_password' => false]);
        $actors = [
            User::factory()->owner()->create(['must_change_password' => false]),
            User::factory()->cashier()->create(),
            User::factory()->trainer()->create(),
            User::factory()->member()->create(),
        ];

        foreach ($actors as $actor) {
            $this->actingAs($actor)->get('/admin/owners')->assertForbidden();
            $this->actingAs($actor)->get('/admin/owners/create')->assertForbidden();
            $this->actingAs($actor)->post('/admin/owners', [
                'name' => 'Owner Palsu',
                'email' => 'palsu@example.test',
                'password' => 'owner12345',
                'password_confirmation' => 'owner12345',
            ])->assertForbidden();
            $this->actingAs($actor)->get("/admin/owners/{$targetOwner->id}/edit")->assertForbidden();
            $this->actingAs($actor)->put("/admin/owners/{$targetOwner->id}", [
                'name' => 'Diubah',
                'email' => $targetOwner->email,
            ])->assertForbidden();
            $this->actingAs($actor)->post("/admin/owners/{$targetOwner->id}/toggle-active")->assertForbidden();
            $this->actingAs($actor)->delete("/admin/owners/{$targetOwner->id}", ['reason' => 'tes'])->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'palsu@example.test']);
        $this->assertDatabaseHas('users', [
            'id' => $targetOwner->id,
            'name' => $targetOwner->name,
            'is_active' => true,
            'deleted_at' => null,
        ]);
    }

    public function test_owner_crud_validates_password_and_never_logs_password(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);

        $this->actingAs($superAdmin)->post('/admin/owners', [
            'name' => 'Owner Lemah',
            'email' => 'lemah@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'lemah@example.test']);

        $this->actingAs($superAdmin)->post('/admin/owners', [
            'name' => 'Owner Aman',
            'email' => 'aman@example.test',
            'password' => 'ownerAman123',
            'password_confirmation' => 'ownerAman123',
            'is_active' => '1',
        ])->assertRedirect('/admin/owners');

        $owner = User::where('email', 'aman@example.test')->firstOrFail();

        $createdLog = ActivityLog::where('action', 'user.created')
            ->where('subject_id', $owner->id)
            ->firstOrFail();

        $this->assertStringNotContainsString('ownerAman123', json_encode($createdLog->new_values));
        $this->assertArrayNotHasKey('password', $createdLog->new_values ?? []);

        $this->actingAs($superAdmin)->put("/admin/owners/{$owner->id}", [
            'name' => 'Owner Aman Diubah',
            'email' => 'aman@example.test',
            'role' => Role::SUPER_ADMIN->value,
            'password' => 'ownerBaru456',
            'password_confirmation' => 'ownerBaru456',
            'is_active' => '1',
        ])->assertRedirect('/admin/owners');

        $updated = $owner->fresh();
        $this->assertSame(Role::OWNER, $updated->role);

        $updatedLog = ActivityLog::where('action', 'user.updated')
            ->where('subject_id', $owner->id)
            ->firstOrFail();

        $this->assertStringNotContainsString('ownerBaru456', json_encode($updatedLog->new_values));
        $this->assertArrayNotHasKey('password', $updatedLog->new_values ?? []);
    }

    public function test_owner_can_create_cashier_and_new_account_must_change_password(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);

        $this->actingAs($owner)->post('/manage/users', [
            'name' => 'Kasir Baru',
            'username' => 'Kasir.Baru',
            'email' => 'kasir.baru@example.test',
            'role' => Role::CASHIER->value,
            'password' => 'kasir12345',
            'password_confirmation' => 'kasir12345',
            'is_active' => '1',
        ])->assertRedirect('/manage/users');

        $created = User::where('email', 'kasir.baru@example.test')->firstOrFail();
        $this->assertSame('kasir.baru', $created->username);
        $this->assertTrue($created->must_change_password);
        $this->assertFalse($created->is_hidden);
    }

    public function test_owner_only_manages_cashier_accounts_on_user_page(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create([
            'username' => 'kasir.lama',
            'email' => 'kasir.lama@example.test',
        ]);

        foreach ([Role::OWNER, Role::TRAINER, Role::MEMBER] as $role) {
            $this->actingAs($owner)->post('/manage/users', [
                'name' => 'Akun Lain',
                'username' => 'akun.'.$role->value,
                'email' => 'akun.'.$role->value.'@example.test',
                'role' => $role->value,
                'password' => 'akun12345',
                'password_confirmation' => 'akun12345',
            ])->assertSessionHasErrors('role');
        }

        $this->actingAs($owner)->put("/manage/users/{$cashier->id}", [
            'name' => 'Kasir Diubah',
            'username' => 'Kasir.Baru',
            'email' => 'kasir.lama@example.test',
            'role' => Role::CASHIER->value,
            'is_active' => '1',
        ])->assertRedirect('/manage/users');

        $cashier->refresh();
        $this->assertSame('Kasir Diubah', $cashier->name);
        $this->assertSame('kasir.baru', $cashier->username);
    }

    public function test_super_admin_can_create_and_update_owner_account(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);

        $this->actingAs($superAdmin)->get('/admin/owners/create')
            ->assertOk()
            ->assertSee('Tambah Owner')
            ->assertDontSee('name="role"', false);

        $this->actingAs($superAdmin)->post('/admin/owners', [
            'name' => 'Owner Baru',
            'email' => 'owner.baru@example.test',
            'role' => Role::SUPER_ADMIN->value,
            'password' => 'owner12345',
            'password_confirmation' => 'owner12345',
            'is_active' => '1',
        ])->assertRedirect('/admin/owners');

        $created = User::where('email', 'owner.baru@example.test')->firstOrFail();
        $this->assertSame(Role::OWNER, $created->role);
        $this->assertTrue($created->must_change_password);
        $this->assertFalse($created->is_hidden);
        $this->assertTrue($created->is_active);

        $created->update(['must_change_password' => false]);

        $this->actingAs($superAdmin)->put("/admin/owners/{$created->id}", [
            'name' => 'Owner Diubah',
            'email' => 'owner.baru@example.test',
            'password' => 'ownerBaru123',
            'password_confirmation' => 'ownerBaru123',
            'is_active' => '1',
        ])->assertRedirect('/admin/owners');

        $updated = $created->fresh();
        $this->assertSame('Owner Diubah', $updated->name);
        $this->assertSame(Role::OWNER, $updated->role);
        $this->assertTrue($updated->must_change_password);
        $this->assertTrue(Hash::check('ownerBaru123', $updated->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.created']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.updated']);
    }

    public function test_super_admin_can_toggle_and_delete_owner_with_reason(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);
        $owner = User::factory()->owner()->create(['must_change_password' => false]);

        $this->actingAs($superAdmin)->post("/admin/owners/{$owner->id}/toggle-active")
            ->assertRedirect();

        $this->assertFalse($owner->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.status_changed']);

        $this->actingAs($superAdmin)->delete("/admin/owners/{$owner->id}")
            ->assertSessionHasErrors('reason');

        $this->actingAs($superAdmin)->delete("/admin/owners/{$owner->id}", ['reason' => 'Tidak aktif'])
            ->assertRedirect('/admin/owners');

        $this->assertSoftDeleted('users', ['id' => $owner->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.deleted']);
    }

    public function test_delete_requires_reason_and_soft_deletes_user(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($owner)->delete("/manage/users/{$cashier->id}")
            ->assertSessionHasErrors('reason');

        $this->actingAs($owner)->delete("/manage/users/{$cashier->id}", ['reason' => 'Resign'])
            ->assertRedirect('/manage/users');

        $this->assertSoftDeleted('users', ['id' => $cashier->id]);
    }
}
