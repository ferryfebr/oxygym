<?php

namespace Tests\Feature;

use App\Models\CashierShift;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierDashboardShiftTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_dashboard_shows_only_own_today_income_without_filter(): void
    {
        $cashier = User::factory()->cashier()->create();
        $otherCashier = User::factory()->cashier()->create();

        Transaction::factory()->create([
            'cashier_id' => $cashier->id,
            'code' => 'OXY-TODAY-0001',
            'total' => 111000,
            'subtotal' => 111000,
            'paid_at' => now(),
        ]);
        Transaction::factory()->create([
            'cashier_id' => $cashier->id,
            'code' => 'OXY-YESTERDAY-0001',
            'total' => 222000,
            'subtotal' => 222000,
            'paid_at' => today()->subDay()->setTime(10, 0),
        ]);
        Transaction::factory()->create([
            'cashier_id' => $otherCashier->id,
            'code' => 'OXY-OTHER-0001',
            'total' => 333000,
            'subtotal' => 333000,
            'paid_at' => now(),
        ]);

        $this->actingAs($cashier)->get('/dashboard')
            ->assertOk()
            ->assertSee('Dasbor Kasir')
            ->assertSee('Pemasukan hari ini')
            ->assertSee('Rp 111.000')
            ->assertDontSee('Rp 222.000')
            ->assertDontSee('Rp 333.000')
            ->assertDontSee('name="from"', false)
            ->assertDontSee('name="to"', false);
    }

    public function test_cashier_transaction_page_shows_all_transactions_and_supports_filters(): void
    {
        $cashier = User::factory()->cashier()->create();
        $otherCashier = User::factory()->cashier()->create();

        Transaction::factory()->create([
            'cashier_id' => $cashier->id,
            'code' => 'OXY-CASHIER-TODAY-0001',
            'paid_at' => now(),
        ]);
        Transaction::factory()->create([
            'cashier_id' => $cashier->id,
            'code' => 'OXY-CASHIER-OLD-0001',
            'paid_at' => today()->subDay()->setTime(10, 0),
        ]);
        Transaction::factory()->create([
            'cashier_id' => $otherCashier->id,
            'code' => 'OXY-OTHER-TODAY-0001',
            'paid_at' => now(),
        ]);
        Transaction::factory()->void()->create([
            'cashier_id' => $otherCashier->id,
            'code' => 'OXY-OTHER-VOID-0001',
            'paid_at' => today()->setTime(11, 0),
        ]);

        $query = http_build_query([
            'from' => today()->subDay()->toDateString(),
            'to' => today()->toDateString(),
            'status' => 'void',
        ]);

        $this->actingAs($cashier)->get('/pos/transactions?'.$query)
            ->assertOk()
            ->assertSee('Terapkan Filter')
            ->assertSee('DIBATALKAN')
            ->assertSee('OXY-OTHER-VOID-0001')
            ->assertDontSee('OXY-CASHIER-TODAY-0001')
            ->assertDontSee('OXY-CASHIER-OLD-0001')
            ->assertDontSee('OXY-OTHER-TODAY-0001');
    }

    public function test_cashier_sees_only_own_shift_history_and_owner_sees_all(): void
    {
        $cashier = User::factory()->cashier()->create(['name' => 'Kasir Satu']);
        $otherCashier = User::factory()->cashier()->create(['name' => 'Kasir Dua']);

        CashierShift::factory()->closed()->state([
            'cashier_id' => $cashier->id,
            'note' => 'Shift Kasir Satu',
        ])->create();

        CashierShift::factory()->closed()->state([
            'cashier_id' => $otherCashier->id,
            'note' => 'Shift Kasir Dua',
        ])->create();

        $this->actingAs($cashier)->get('/pos/shifts?cashier_id='.$otherCashier->id)
            ->assertOk()
            ->assertSee('Riwayat Shift Saya')
            ->assertSee('Shift Kasir Satu')
            ->assertDontSee('Shift Kasir Dua')
            ->assertDontSee('Kasir Dua');

        $owner = User::factory()->owner()->create(['must_change_password' => false]);

        $this->actingAs($owner)->get('/pos/shifts')
            ->assertOk()
            ->assertSee('Riwayat Shift Kasir')
            ->assertSee('Kasir Satu')
            ->assertSee('Kasir Dua')
            ->assertSee('Shift Kasir Satu')
            ->assertSee('Shift Kasir Dua');
    }

    public function test_shift_history_shows_open_and_closed_status_and_expected_cash(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)->post('/pos/shifts/open', [
            'opening_cash' => 100000,
        ])->assertRedirect('/pos');

        $this->actingAs($cashier)->get('/pos/shifts')
            ->assertOk()
            ->assertSee('TERBUKA')
            ->assertSee('Rp 100.000');

        $this->actingAs($cashier)->post('/pos/shifts/close', [
            'closing_cash' => 100000,
            'note' => 'Tutup sore',
        ])->assertRedirect('/pos');

        $this->actingAs($cashier)->get('/pos/shifts')
            ->assertOk()
            ->assertSee('DITUTUP')
            ->assertSee('Tutup sore')
            ->assertSee('Rp 100.000');
    }

    public function test_trainer_and_member_cannot_access_shift_history(): void
    {
        $trainer = User::factory()->trainer()->create();
        $member = User::factory()->member()->create();

        $this->actingAs($trainer)->get('/pos/shifts')->assertForbidden();
        $this->actingAs($member)->get('/pos/shifts')->assertForbidden();
    }
}
