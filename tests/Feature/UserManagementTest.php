<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $this->actingAs($owner)->get('/manage/users')
            ->assertOk()
            ->assertDontSee($superAdmin->email)
            ->assertSee($cashier->email);

        $this->actingAs($owner)->get("/manage/users/{$superAdmin->id}/edit")
            ->assertNotFound();

        $this->actingAs($owner)->delete("/manage/users/{$superAdmin->id}", ['reason' => 'tes'])
            ->assertNotFound();
    }

    public function test_super_admin_sees_super_admin_in_user_list(): void
    {
        $superAdmin = User::factory()->superAdmin()->create([
            'must_change_password' => false,
            'email' => 'superadmin@example.test',
        ]);
        $otherSuper = User::factory()->superAdmin()->create([
            'must_change_password' => false,
            'email' => 'supersatu@example.test',
        ]);

        $this->actingAs($superAdmin)->get('/manage/users')
            ->assertOk()
            ->assertSee($otherSuper->email);
    }

    public function test_owner_can_create_cashier_and_new_account_must_change_password(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);

        $this->actingAs($owner)->post('/manage/users', [
            'name' => 'Kasir Baru',
            'email' => 'kasir.baru@example.test',
            'role' => Role::CASHIER->value,
            'password' => 'kasir12345',
            'password_confirmation' => 'kasir12345',
            'is_active' => '1',
        ])->assertRedirect('/manage/users');

        $created = User::where('email', 'kasir.baru@example.test')->firstOrFail();
        $this->assertTrue($created->must_change_password);
        $this->assertFalse($created->is_hidden);
    }

    public function test_owner_cannot_create_privileged_roles(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);

        $this->actingAs($owner)->post('/manage/users', [
            'name' => 'Owner Baru',
            'email' => 'owner.baru@example.test',
            'role' => Role::OWNER->value,
            'password' => 'owner12345',
            'password_confirmation' => 'owner12345',
        ])->assertSessionHasErrors('role');
    }

    public function test_super_admin_can_create_any_role_and_hidden_super_admin(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);

        $this->actingAs($superAdmin)->post('/manage/users', [
            'name' => 'Super Kedua',
            'email' => 'super.kedua@example.test',
            'role' => Role::SUPER_ADMIN->value,
            'password' => 'super12345',
            'password_confirmation' => 'super12345',
        ])->assertRedirect('/manage/users');

        $created = User::where('email', 'super.kedua@example.test')->firstOrFail();
        $this->assertTrue($created->is_hidden);
    }

    public function test_promoting_user_to_super_admin_marks_account_hidden(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($superAdmin)->put("/manage/users/{$cashier->id}", [
            'name' => $cashier->name,
            'email' => $cashier->email,
            'role' => Role::SUPER_ADMIN->value,
            'is_active' => '1',
        ])->assertRedirect('/manage/users');

        $this->assertTrue($cashier->fresh()->is_hidden);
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
