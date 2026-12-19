<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Member;
use App\Models\RetentionSetting;
use App\Models\User;
use Database\Seeders\MemberSeeder;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_env_accounts_and_default_retention_settings(): void
    {
        $this->seed(ProductionSeeder::class);

        $superAdmin = User::where('email', env('SUPERADMIN_EMAIL'))->firstOrFail();
        $owner = User::where('email', env('OWNER_EMAIL'))->firstOrFail();

        $this->assertSame(Role::SUPER_ADMIN, $superAdmin->role);
        $this->assertTrue($superAdmin->is_hidden);
        $this->assertTrue($superAdmin->must_change_password);

        $this->assertSame(Role::OWNER, $owner->role);
        $this->assertFalse($owner->is_hidden);
        $this->assertTrue($owner->must_change_password);

        $this->assertSame(4, RetentionSetting::count());
        $this->assertDatabaseHas('retention_settings', [
            'category' => 'activity_logs',
            'mode' => 'rows',
            'limit_value' => 10000,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('retention_settings', [
            'category' => 'transactions',
            'mode' => 'months',
            'limit_value' => 24,
        ]);
    }

    public function test_member_seeder_imports_recorded_members_with_row_numbers_and_dates(): void
    {
        $this->seed(MemberSeeder::class);

        $this->assertDatabaseCount('members', 71);

        $aldo = Member::where('name', '(1) Aldo Mental (kurang jelas)')->firstOrFail();
        $this->assertSame('085348760315', $aldo->phone);
        $this->assertSame('2026-12-14', $aldo->joined_at->toDateString());
        $this->assertSame('not_member', $aldo->membership_status);

        $wary = Member::where('name', '(50) Wary (kurang jelas)')->firstOrFail();
        $this->assertNull($wary->phone);
        $this->assertSame('2026-12-15', $wary->joined_at->toDateString());

        $nafa = Member::where('name', '(73) NAFA (kurang jelas)')->firstOrFail();
        $this->assertSame('085823045906', $nafa->phone);
        $this->assertSame('2026-12-17', $nafa->joined_at->toDateString());

        $ahmad = Member::where('name', 'Ahmad')->firstOrFail();
        $this->assertSame('085397452940', $ahmad->phone);
        $this->assertSame('2026-12-19', $ahmad->joined_at->toDateString());

        $this->assertDatabaseMissing('members', ['name' => '(64) Tulisan dicoret/tidak terbaca']);
        $this->assertSame(13, Member::whereNotNull('phone')->count());
    }
}
