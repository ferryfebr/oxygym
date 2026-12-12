<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_cannot_see_super_admin_activity_logs(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create();

        ActivityLog::factory()->create([
            'user_id' => $cashier->id,
            'actor_role' => 'cashier',
            'action' => 'member.created',
        ]);
        ActivityLog::factory()->bySuperAdmin()->create(['action' => 'retention.updated']);

        $this->actingAs($owner)->get('/manage/activity-logs')
            ->assertOk()
            ->assertSee('member.created')
            ->assertDontSee('retention.updated');
    }

    public function test_super_admin_sees_all_activity_logs(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);

        ActivityLog::factory()->bySuperAdmin()->create(['action' => 'retention.updated']);

        $this->actingAs($superAdmin)->get('/manage/activity-logs')
            ->assertOk()
            ->assertSee('retention.updated');
    }

    public function test_cashier_cannot_access_activity_logs(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)->get('/manage/activity-logs')->assertForbidden();
    }

    public function test_auth_category_filter(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);

        ActivityLog::factory()->auth()->create(['action' => 'auth.login']);
        ActivityLog::factory()->create(['action' => 'member.created']);

        $this->actingAs($owner)->get('/manage/activity-logs?category=auth')
            ->assertSee('auth.login')
            ->assertDontSee('>member.created<');
    }
}
