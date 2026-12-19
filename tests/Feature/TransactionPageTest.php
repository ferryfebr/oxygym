<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TransactionPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-12 10:00:00', config('app.timezone')));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    public function test_cashier_sees_all_transactions_including_cancelled(): void
    {
        $cashier = User::factory()->cashier()->create();
        $otherCashier = User::factory()->cashier()->create();

        Transaction::factory()->create([
            'cashier_id' => $cashier->id,
            'code' => 'OXY-20261212-0001',
            'paid_at' => now(),
        ]);
        Transaction::factory()->create([
            'cashier_id' => $cashier->id,
            'code' => 'OXY-20261211-0002',
            'paid_at' => today()->subDay()->setTime(12, 0),
        ]);
        Transaction::factory()->create([
            'cashier_id' => $otherCashier->id,
            'code' => 'OXY-20261212-0003',
            'paid_at' => now(),
        ]);
        Transaction::factory()->void()->create([
            'cashier_id' => $otherCashier->id,
            'code' => 'OXY-20261212-0004',
            'paid_at' => now(),
        ]);

        $this->actingAs($cashier)->get('/pos/transactions')
            ->assertOk()
            ->assertSee('Terapkan Filter')
            ->assertSee('OXY-20261212-0001')
            ->assertSee('OXY-20261211-0002')
            ->assertSee('OXY-20261212-0003')
            ->assertSee('OXY-20261212-0004')
            ->assertSee('DIBATALKAN');
    }

    public function test_owner_sees_all_transactions_with_date_filter(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create();

        Transaction::factory()->create([
            'cashier_id' => $cashier->id,
            'code' => 'OXY-20261210-0001',
            'paid_at' => today()->setDate(2026, 12, 10)->setTime(10, 0),
        ]);
        Transaction::factory()->create([
            'cashier_id' => $cashier->id,
            'code' => 'OXY-20261212-0002',
            'paid_at' => now(),
        ]);

        $this->actingAs($owner)->get('/manage/transactions')
            ->assertOk()
            ->assertSee('OXY-20261210-0001')
            ->assertSee('OXY-20261212-0002');

        $this->actingAs($owner)->get('/manage/transactions?from=2026-12-11&to=2026-12-12')
            ->assertOk()
            ->assertSee('OXY-20261212-0002')
            ->assertDontSee('OXY-20261210-0001');
    }

    public function test_manage_transaction_detail_renders_without_receipt_route(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $transaction = Transaction::factory()->create(['cashier_id' => User::factory()->cashier()]);

        $this->actingAs($owner)->get("/manage/transactions/{$transaction->id}")
            ->assertOk()
            ->assertSee($transaction->code)
            ->assertDontSee('Lihat struk');

        $this->actingAs($owner)->get("/pos/receipt/{$transaction->id}")->assertNotFound();
    }

    public function test_trainer_cannot_access_pos_or_manage_transactions(): void
    {
        $trainer = User::factory()->trainer()->create();

        $this->actingAs($trainer)->get('/pos')->assertForbidden();
        $this->actingAs($trainer)->get('/manage/transactions')->assertForbidden();
    }
}
