<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\RetentionSetting;
use App\Models\User;
use App\Services\StorageMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_can_manage_retention_settings(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $setting = RetentionSetting::create([
            'category' => 'activity_logs',
            'mode' => 'rows',
            'limit_value' => 10000,
            'is_active' => true,
        ]);

        $this->actingAs($owner)->get('/admin/retention-settings')->assertForbidden();
        $this->actingAs($owner)->put("/admin/retention-settings/{$setting->id}", [
            'mode' => 'days',
            'limit_value' => 30,
            'is_active' => '1',
        ])->assertForbidden();

        $this->actingAs($superAdmin)->get('/admin/retention-settings')
            ->assertOk()
            ->assertSee('activity_logs');

        $this->actingAs($superAdmin)->put("/admin/retention-settings/{$setting->id}", [
            'mode' => 'days',
            'limit_value' => 30,
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame('days', $setting->fresh()->mode);
        $this->assertSame(30, $setting->fresh()->limit_value);
        $this->assertDatabaseHas('activity_logs', ['action' => 'retention.updated']);
    }

    public function test_retention_page_shows_hosting_quota_and_usage(): void
    {
        config(['monitoring.hosting_quota_mb' => 2048]);

        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);

        $this->actingAs($superAdmin)->get('/admin/retention-settings')
            ->assertOk()
            ->assertSee('Kuota hosting')
            ->assertSee('2048 MB')
            ->assertSee('Terpakai')
            ->assertSee('dari kuota');

        $usage = app(StorageMonitor::class)->hostingUsage();

        $this->assertSame(2048, $usage['quota_mb']);
        $this->assertSame(2048 * 1024 * 1024, $usage['quota_bytes']);
        $this->assertSame($usage['database_bytes'] + $usage['storage_bytes'], $usage['used_bytes']);
        $this->assertSame(max(0, $usage['quota_bytes'] - $usage['used_bytes']), $usage['free_bytes']);
        $this->assertGreaterThanOrEqual(0, $usage['percent']);
        $this->assertLessThanOrEqual(100, $usage['percent']);
    }

    public function test_hosting_usage_handles_zero_and_custom_quota(): void
    {
        $monitor = app(StorageMonitor::class);

        $zero = $monitor->hostingUsage(0);
        $this->assertSame(0, $zero['quota_mb']);
        $this->assertSame(0, $zero['quota_bytes']);
        $this->assertSame(0, $zero['percent']);
        $this->assertSame(0, $zero['free_bytes']);

        $custom = $monitor->hostingUsage(512);
        $this->assertSame(512, $custom['quota_mb']);
        $this->assertSame(512 * 1024 * 1024, $custom['quota_bytes']);
        $this->assertGreaterThanOrEqual(0, $custom['percent']);
        $this->assertLessThanOrEqual(100, $custom['percent']);
    }

    public function test_retention_routes_reject_non_super_admin_roles(): void
    {
        $setting = RetentionSetting::create([
            'category' => 'activity_logs',
            'mode' => 'rows',
            'limit_value' => 10000,
            'is_active' => true,
        ]);

        $actors = [
            User::factory()->owner()->create(['must_change_password' => false]),
            User::factory()->cashier()->create(),
            User::factory()->trainer()->create(),
            User::factory()->member()->create(),
        ];

        foreach ($actors as $actor) {
            $this->actingAs($actor)->get('/admin/retention-settings')->assertForbidden();
            $this->actingAs($actor)->put("/admin/retention-settings/{$setting->id}", [
                'mode' => 'days',
                'limit_value' => 99,
                'is_active' => '1',
            ])->assertForbidden();
        }

        $this->assertSame(10000, $setting->fresh()->limit_value);
    }

    public function test_removed_admin_storage_backup_and_archive_routes_are_unavailable(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);

        $this->actingAs($superAdmin)->get('/admin/storage')->assertNotFound();
        $this->actingAs($superAdmin)->get('/admin/backups')->assertNotFound();
        $this->actingAs($superAdmin)->get('/admin/backups/oxygym-test.sql')->assertNotFound();
        $this->actingAs($superAdmin)->get('/admin/archives/transactions-2024-01.csv')->assertNotFound();
    }

    public function test_retention_update_is_logged_with_old_values(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);
        $setting = RetentionSetting::create([
            'category' => 'visits',
            'mode' => 'days',
            'limit_value' => 365,
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin)->put("/admin/retention-settings/{$setting->id}", [
            'mode' => 'days',
            'limit_value' => 180,
            'is_active' => '1',
        ]);

        $log = ActivityLog::where('action', 'retention.updated')->firstOrFail();
        $this->assertSame(365, $log->old_values['limit_value']);
        $this->assertSame(180, $log->new_values['limit_value']);
    }
}
