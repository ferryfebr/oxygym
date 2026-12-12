<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\RetentionSetting;
use App\Models\User;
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
}
