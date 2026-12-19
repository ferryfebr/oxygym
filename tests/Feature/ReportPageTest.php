<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Membership;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-18 10:00:00', config('app.timezone')));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    public function test_reports_default_to_daily_sales_and_paginate_50_rows(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);

        $this->actingAs($owner)->get('/manage/reports?from=2026-10-20&to=2026-12-18')
            ->assertOk()
            ->assertSee('Penjualan Harian')
            ->assertSee('aria-current="page"', false)
            ->assertSee('1–50 dari 60')
            ->assertSee('Ekspor CSV');

        $this->actingAs($owner)->get('/manage/reports?from=2026-10-20&to=2026-12-18&page=2')
            ->assertOk()
            ->assertSee('51–60 dari 60');
    }

    public function test_transactions_tab_shows_only_transactions_paginated_per_50(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create();

        foreach (range(1, 55) as $index) {
            Transaction::factory()->create([
                'cashier_id' => $cashier->id,
                'code' => 'OXY-20261218-'.str_pad((string) $index, 4, '0', STR_PAD_LEFT),
                'paid_at' => today()->setTime(9, 0),
            ]);
        }

        $this->actingAs($owner)->get('/manage/reports?tab=transactions&from='.today()->toDateString().'&to='.today()->toDateString())
            ->assertOk()
            ->assertSee('OXY-20261218-0001')
            ->assertSee('1–50 dari 55')
            ->assertDontSee('OXY-20261218-0055');

        $this->actingAs($owner)->get('/manage/reports?tab=transactions&from='.today()->toDateString().'&to='.today()->toDateString().'&page=2')
            ->assertOk()
            ->assertSee('OXY-20261218-0055')
            ->assertSee('51–55 dari 55');
    }

    public function test_members_and_expiring_tabs_are_paginated(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);

        foreach (range(1, 55) as $index) {
            $member = Member::factory()->create([
                'name' => 'Member Baru '.$index,
                'joined_at' => today(),
            ]);

            Membership::factory()->state([
                'member_id' => $member->id,
            ])->expiringIn(3)->create();
        }

        $this->actingAs($owner)->get('/manage/reports?tab=members&from='.today()->toDateString().'&to='.today()->toDateString())
            ->assertOk()
            ->assertSee('Member Baru')
            ->assertSee('1–50 dari 55');

        $this->actingAs($owner)->get('/manage/reports?tab=members&from='.today()->toDateString().'&to='.today()->toDateString().'&page=2')
            ->assertOk()
            ->assertSee('51–55 dari 55');

        $this->actingAs($owner)->get('/manage/reports?tab=expiring')
            ->assertOk()
            ->assertSee('Member Hampir Habis (H-5)')
            ->assertSee('1–50 dari 55');

        $this->actingAs($owner)->get('/manage/reports?tab=expiring&page=2')
            ->assertOk()
            ->assertSee('51–55 dari 55');
    }

    public function test_attendance_tab_renders_and_invalid_tab_falls_back_to_sales(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);

        $this->actingAs($owner)->get('/manage/reports?tab=attendance&from=2026-10-20&to=2026-12-18')
            ->assertOk()
            ->assertSee('Kehadiran')
            ->assertSee('Jumlah Kunjungan')
            ->assertSee('1–50 dari 60');

        $this->actingAs($owner)->get('/manage/reports?tab=tidak-ada')
            ->assertOk()
            ->assertSee('Penjualan Harian');
    }
}
