<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_dashboard_filters_date_range_and_shows_revenue_by_payment_method(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create();

        Transaction::factory()->create([
            'cashier_id' => $cashier->id,
            'total' => 100000,
            'subtotal' => 100000,
            'payment_method' => PaymentMethod::CASH,
            'paid_at' => today()->setTime(9, 0),
        ]);
        Transaction::factory()->create([
            'cashier_id' => $cashier->id,
            'total' => 250000,
            'subtotal' => 250000,
            'payment_method' => PaymentMethod::QRIS,
            'paid_at' => today()->setTime(10, 0),
        ]);
        Transaction::factory()->create([
            'cashier_id' => $cashier->id,
            'total' => 300000,
            'subtotal' => 300000,
            'payment_method' => PaymentMethod::TRANSFER,
            'paid_at' => today()->subDay()->setTime(11, 0),
        ]);
        Transaction::factory()->create([
            'cashier_id' => $cashier->id,
            'total' => 50000,
            'subtotal' => 50000,
            'payment_method' => PaymentMethod::CASH,
            'paid_at' => today()->subDays(45)->setTime(11, 0),
        ]);
        Transaction::factory()->void()->create([
            'cashier_id' => $cashier->id,
            'total' => 999000,
            'subtotal' => 999000,
            'payment_method' => PaymentMethod::CASH,
            'paid_at' => today()->setTime(12, 0),
        ]);
        Member::factory()->create(['joined_at' => today()]);

        $this->actingAs($owner)->get('/manage/dashboard?from='.today()->subDay()->toDateString().'&to='.today()->toDateString())
            ->assertOk()
            ->assertSee('Omzet periode')
            ->assertSee('Rp 650.000')
            ->assertSee('Omzet per metode pembayaran')
            ->assertSee('Tunai')
            ->assertSee('Rp 100.000')
            ->assertSee('QRIS')
            ->assertSee('Rp 250.000')
            ->assertSee('Transfer')
            ->assertSee('Rp 300.000')
            ->assertSee('1 trx')
            ->assertSee('Member baru di periode')
            ->assertDontSee('Rp 50.000')
            ->assertDontSee('Rp 999.000');

        $this->actingAs($owner)->get('/manage/dashboard?from='.today()->toDateString().'&to='.today()->toDateString())
            ->assertOk()
            ->assertSee('Rp 350.000')
            ->assertDontSee('Rp 300.000')
            ->assertDontSee('Rp 650.000');
    }

    public function test_dashboard_defaults_to_current_month_and_has_preset_links(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);

        $this->actingAs($owner)->get('/manage/dashboard')
            ->assertOk()
            ->assertSee('Hari ini')
            ->assertSee('7 hari terakhir')
            ->assertSee('30 hari terakhir')
            ->assertSee('Bulan ini')
            ->assertDontSee('Grafik omzet')
            ->assertSee('Rp 0');
    }
}
