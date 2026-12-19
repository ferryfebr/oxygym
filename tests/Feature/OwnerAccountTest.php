<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OwnerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_update_email_and_password_with_current_credentials(): void
    {
        $owner = User::factory()->owner()->create([
            'name' => 'Owner Utama',
            'username' => 'owner',
            'email' => 'owner@example.test',
            'password' => 'password123',
            'must_change_password' => false,
        ]);
        User::factory()->create(['email' => 'dipakai@example.test']);

        $this->actingAs($owner)->get('/manage/account')
            ->assertOk()
            ->assertSee('Akun Saya')
            ->assertSee('Email sebelumnya')
            ->assertSee('Password sebelumnya')
            ->assertSee('Email baru')
            ->assertDontSee('value="owner@example.test"', false)
            ->assertSee('Password baru (opsional)');

        $this->actingAs($owner)->put('/manage/account', [
            'current_email' => 'salah@example.test',
            'current_password' => 'password123',
            'email' => 'owner.baru@example.test',
            'password' => 'ownerBaru123',
            'password_confirmation' => 'ownerBaru123',
        ])->assertSessionHasErrors(['current_email' => 'Email sebelumnya tidak sesuai.']);

        $this->actingAs($owner)->put('/manage/account', [
            'current_email' => 'owner@example.test',
            'current_password' => 'salah123',
            'email' => 'owner.baru@example.test',
            'password' => 'ownerBaru123',
            'password_confirmation' => 'ownerBaru123',
        ])->assertSessionHasErrors(['current_password' => 'Password sebelumnya tidak sesuai.']);

        $this->actingAs($owner)->put('/manage/account', [
            'current_email' => 'owner@example.test',
            'current_password' => 'password123',
            'email' => 'dipakai@example.test',
        ])->assertSessionHasErrors('email');

        $this->actingAs($owner)->put('/manage/account', [
            'current_email' => 'owner@example.test',
            'current_password' => 'password123',
            'email' => 'owner.baru@example.test',
            'password' => 'ownerBaru123',
            'password_confirmation' => 'ownerBaru123',
        ])->assertRedirect('/manage/account');

        $owner->refresh();
        $this->assertSame('owner.baru@example.test', $owner->email);
        $this->assertSame('owner', $owner->username);
        $this->assertTrue(Hash::check('ownerBaru123', $owner->password));
        $this->assertFalse($owner->must_change_password);

        $log = ActivityLog::where('action', 'user.account_updated')->firstOrFail();
        $this->assertStringNotContainsString('ownerBaru123', json_encode($log->new_values));

        $this->post('/logout');
        $this->post('/login', [
            'email' => 'owner.baru@example.test',
            'password' => 'ownerBaru123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($owner);
    }

    public function test_owner_can_change_email_only_without_changing_password(): void
    {
        $owner = User::factory()->owner()->create([
            'email' => 'owner@example.test',
            'password' => 'password123',
            'must_change_password' => false,
        ]);

        $this->actingAs($owner)->put('/manage/account', [
            'current_email' => 'owner@example.test',
            'current_password' => 'password123',
            'email' => 'owner.baru@example.test',
        ])->assertRedirect('/manage/account');

        $owner->refresh();
        $this->assertSame('owner.baru@example.test', $owner->email);
        $this->assertTrue(Hash::check('password123', $owner->password));
    }

    public function test_non_owner_cannot_access_owner_account_settings(): void
    {
        foreach ([
            User::factory()->cashier()->create(),
            User::factory()->trainer()->create(),
            User::factory()->member()->create(),
        ] as $actor) {
            $this->actingAs($actor)->get('/manage/account')->assertForbidden();
            $this->actingAs($actor)->put('/manage/account', [
                'current_email' => $actor->email,
                'current_password' => 'password',
                'email' => 'baru@example.test',
            ])->assertForbidden();
        }
    }
}
