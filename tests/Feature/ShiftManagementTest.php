<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\CashierShift;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ShiftManagementTest extends TestCase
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

    public function test_owner_can_edit_shift_and_expected_cash_is_recalculated(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create();
        $shift = CashierShift::factory()->closed()->state([
            'cashier_id' => $cashier->id,
            'opened_at' => today()->setTime(8, 0),
            'closed_at' => today()->setTime(17, 0),
            'opening_cash' => 100000,
            'expected_cash' => 100000,
            'closing_cash' => 100000,
        ])->create();

        Transaction::factory()->create([
            'cashier_id' => $cashier->id,
            'shift_id' => $shift->id,
            'total' => 50000,
            'subtotal' => 50000,
            'payment_method' => PaymentMethod::CASH,
            'status' => TransactionStatus::PAID,
            'paid_at' => today()->setTime(9, 0),
        ]);

        $this->actingAs($cashier)->put("/pos/shifts/{$shift->id}", [
            'opening_cash' => 200000,
            'closing_cash' => 250000,
            'note' => 'Tidak boleh',
        ])->assertForbidden();

        $this->actingAs($owner)->put("/pos/shifts/{$shift->id}", [
            'opening_cash' => 200000,
            'closing_cash' => 260000,
            'note' => 'Koreksi owner',
        ])->assertRedirect();

        $shift->refresh();
        $this->assertSame(200000, $shift->opening_cash);
        $this->assertSame(250000, $shift->expected_cash);
        $this->assertSame(260000, $shift->closing_cash);
        $this->assertSame('Koreksi owner', $shift->note);
        $this->assertDatabaseHas('activity_logs', ['action' => 'shift.updated']);
    }

    public function test_shift_history_filters_range_and_sums_cash_difference_per_role(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create(['name' => 'Kasir Satu']);
        $otherCashier = User::factory()->cashier()->create(['name' => 'Kasir Dua']);

        CashierShift::factory()->closed()->state([
            'cashier_id' => $cashier->id,
            'opened_at' => today()->setTime(8, 0),
            'closed_at' => today()->setTime(17, 0),
            'expected_cash' => 100000,
            'closing_cash' => 150000,
        ])->create();
        CashierShift::factory()->closed()->state([
            'cashier_id' => $cashier->id,
            'opened_at' => today()->subDay()->setTime(8, 0),
            'closed_at' => today()->subDay()->setTime(17, 0),
            'expected_cash' => 150000,
            'closing_cash' => 140000,
        ])->create();
        CashierShift::factory()->closed()->state([
            'cashier_id' => $otherCashier->id,
            'opened_at' => today()->setTime(8, 0),
            'closed_at' => today()->setTime(17, 0),
            'expected_cash' => 200000,
            'closing_cash' => 220000,
        ])->create();
        CashierShift::factory()->closed()->state([
            'cashier_id' => $cashier->id,
            'opened_at' => today()->subMonths(2)->setTime(8, 0),
            'closed_at' => today()->subMonths(2)->setTime(17, 0),
            'expected_cash' => 100000,
            'closing_cash' => 200000,
        ])->create();

        $range = 'from='.today()->toDateString().'&to='.today()->toDateString();

        $this->actingAs($owner)->get('/pos/shifts?'.$range)
            ->assertOk()
            ->assertSee('Akumulasi selisih kas')
            ->assertSee('Rp 70.000')
            ->assertSee('Hari ini')
            ->assertSee('Minggu ini')
            ->assertSee('Bulan ini')
            ->assertSee('Ubah');

        $this->actingAs($cashier)->get('/pos/shifts?'.$range)
            ->assertOk()
            ->assertSee('Rp 50.000')
            ->assertDontSee('Rp 70.000')
            ->assertDontSee('Kasir Dua')
            ->assertDontSee('Ubah');
    }
}
