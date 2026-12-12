<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\RetentionSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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

    public function test_storage_monitor_is_super_admin_only(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);
        $owner = User::factory()->owner()->create(['must_change_password' => false]);

        $this->actingAs($owner)->get('/admin/storage')->assertForbidden();
        $this->actingAs($superAdmin)->get('/admin/storage')->assertOk()->assertSee('Monitor Penyimpanan');
    }

    public function test_backup_and_archive_downloads_are_limited_to_super_admin(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);
        $owner = User::factory()->owner()->create(['must_change_password' => false]);

        Storage::disk('local')->put('backups/oxygym-test.sql', '-- dump');
        Storage::disk('local')->put('archives/transactions-2024-01.csv', "Kode,Waktu\nOXY-1,2024-01-01");

        $this->actingAs($owner)->get('/admin/backups/oxygym-test.sql')->assertForbidden();
        $this->actingAs($owner)->get('/admin/archives/transactions-2024-01.csv')->assertForbidden();

        $this->actingAs($superAdmin)->get('/admin/backups')->assertOk()->assertSee('oxygym-test.sql');
        $this->actingAs($superAdmin)->get('/admin/backups/oxygym-test.sql')->assertOk();
        $this->actingAs($superAdmin)->get('/admin/archives/transactions-2024-01.csv')->assertOk();

        $this->assertDatabaseHas('activity_logs', ['action' => 'backup.downloaded']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'archive.downloaded']);
    }

    public function test_invalid_download_filename_is_rejected(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['must_change_password' => false]);

        $this->actingAs($superAdmin)->get('/admin/backups/..%2F.env')->assertNotFound();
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
