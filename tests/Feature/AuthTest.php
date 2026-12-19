<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_login_and_is_redirected_by_role(): void
    {
        $cases = [
            [Role::SUPER_ADMIN, '/admin/owners'],
            [Role::OWNER, '/manage/dashboard'],
            [Role::CASHIER, null],
            [Role::TRAINER, '/trainer/dashboard'],
            [Role::MEMBER, '/member/dashboard'],
        ];

        foreach ($cases as [$role, $destination]) {
            $user = User::factory()->create([
                'role' => $role,
                'password' => 'rahasia123',
            ]);

            $response = $this->post('/login', [
                'email' => $user->email,
                'password' => 'rahasia123',
            ]);

            $response->assertRedirect('/dashboard');

            $dashboard = $this->actingAs($user)->get('/dashboard');

            if ($destination === null) {
                $dashboard->assertOk()->assertSee('Dasbor Kasir');
            } else {
                $dashboard->assertRedirect($destination);
            }

            $this->post('/logout');
        }
    }

    public function test_member_can_login_with_username_or_email(): void
    {
        $member = User::factory()->member()->create([
            'username' => 'budi.login',
            'email' => 'budi.login@example.test',
            'password' => 'rahasia123',
        ]);

        $this->post('/login', [
            'email' => 'BUDI.LOGIN',
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($member);
        $this->post('/logout');

        $this->post('/login', [
            'email' => 'budi.login@example.test',
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($member);
    }

    public function test_login_page_has_no_remember_me_option(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Ingat saya di perangkat ini')
            ->assertDontSee('name="remember"', false)
            ->assertDontSee('brand__name', false)
            ->assertDontSee('brand__tagline', false)
            ->assertSee('rel="icon"', false)
            ->assertSee('brand/logo-mark.svg', false)
            ->assertSee('brand/logo-mark.png', false)
            ->assertSee('Username')
            ->assertDontSee('Username atau Email')
            ->assertSee('Lupa kata sandi? Hubungi owner.')
            ->assertDontSee('atau super admin');
    }

    public function test_member_can_change_own_password_using_current_password(): void
    {
        $user = User::factory()->member()->create([
            'password' => 'rahasia123',
            'must_change_password' => false,
        ]);

        $this->actingAs($user)->get('/member/dashboard')
            ->assertOk()
            ->assertSee('Ganti Password')
            ->assertSee(route('password.change'), false);

        $this->actingAs($user)->get('/password/change')
            ->assertOk()
            ->assertSee('Kata sandi saat ini')
            ->assertSee('Kata sandi baru')
            ->assertSee('Ulangi kata sandi baru');

        $this->actingAs($user)->put('/password/change', [
            'current_password' => 'salah123',
            'password' => 'baruRahasia123',
            'password_confirmation' => 'baruRahasia123',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put('/password/change', [
            'current_password' => 'rahasia123',
            'password' => 'baruRahasia123',
            'password_confirmation' => 'baruRahasia123',
        ])->assertRedirect('/dashboard');

        $this->assertTrue(Hash::check('baruRahasia123', $user->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.password_changed']);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create(['password' => 'rahasia123']);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'auth.login_failed',
            'category' => 'auth',
        ]);
    }

    public function test_failed_login_is_logged_and_rate_limited(): void
    {
        User::factory()->create(['password' => 'rahasia123']);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email' => 'wrong@example.test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->from('/login')->post('/login', [
            'email' => 'wrong@example.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertSame(5, ActivityLog::where('action', 'auth.login_failed')->count());
    }

    public function test_login_success_is_logged_and_session_regenerated(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'auth.login',
            'actor_role' => Role::CASHIER->value,
        ]);
    }

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_inactive_user_session_is_terminated(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_must_change_password_redirects_until_changed(): void
    {
        $user = User::factory()->mustChangePassword()->create(['password' => 'rahasia123']);

        $this->actingAs($user)
            ->get('/manage/dashboard')
            ->assertRedirect('/password/change');

        $this->actingAs($user)->put('/password/change', [
            'current_password' => 'rahasia123',
            'password' => 'baruRahasia123',
            'password_confirmation' => 'baruRahasia123',
        ])->assertRedirect('/dashboard');

        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('baruRahasia123', $user->fresh()->password));
    }

    public function test_role_middleware_rejects_wrong_roles(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)->get('/manage/users')->assertForbidden();
        $this->actingAs($cashier)->get('/trainer/dashboard')->assertForbidden();
        $this->actingAs($cashier)->get('/pos')->assertRedirect('/pos/shifts');
    }

    public function test_password_must_contain_letters_and_numbers(): void
    {
        $user = User::factory()->mustChangePassword()->create(['password' => 'rahasia123']);

        $this->actingAs($user)->put('/password/change', [
            'current_password' => 'rahasia123',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');

        $this->assertTrue($user->fresh()->must_change_password);
    }
}
