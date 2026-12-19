<?php

namespace Tests\Feature;

use App\Models\CashierShift;
use App\Models\Member;
use App\Models\Package;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BackdateFeatureTest extends TestCase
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

    public function test_owner_can_backdate_checkout_and_new_member_joined_date(): void
    {
        config(['features.backdate_enabled' => true]);
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        CashierShift::factory()->state(['cashier_id' => $owner->id])->create();
        $package = Package::factory()->duration(30)->create(['name' => 'Bulanan', 'price' => 350000]);

        $this->actingAs($owner)->get('/pos')
            ->assertOk()
            ->assertSee('Tanggal transaksi (fitur sementara)');

        $this->actingAs($owner)->post('/pos/checkout', [
            'guest_name' => 'Member Lama',
            'guest_phone' => '081211112222',
            'transaction_date' => '2026-11-15',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertRedirect(route('pos.index'));

        $member = Member::where('phone', '081211112222')->firstOrFail();
        $transaction = Transaction::firstOrFail();

        $this->assertSame('2026-11-15', $member->joined_at->toDateString());
        $this->assertSame('2026-11-15', $transaction->paid_at->toDateString());
        $this->assertStringStartsWith('OXY-20261115-', $transaction->code);
        $this->assertDatabaseHas('memberships', [
            'member_id' => $member->id,
            'start_date' => '2026-11-15 00:00:00',
            'end_date' => '2026-12-14 00:00:00',
        ]);
    }

    public function test_cashier_cannot_use_backdate_and_disabled_feature_ignores_it(): void
    {
        config(['features.backdate_enabled' => true]);
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $package = Package::factory()->duration(30)->create();

        $this->actingAs($cashier)->post('/pos/checkout', [
            'guest_name' => 'Tamu Kasir',
            'guest_phone' => '081211113333',
            'transaction_date' => '2026-11-15',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertRedirect();

        $this->assertSame('2026-12-18', Transaction::firstOrFail()->paid_at->toDateString());

        config(['features.backdate_enabled' => false]);
        CashierShift::query()->update([
            'closed_at' => today()->setTime(21, 0),
            'closing_cash' => 500000,
            'expected_cash' => 500000,
        ]);
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        CashierShift::factory()->state(['cashier_id' => $owner->id])->create();

        $this->actingAs($owner)->post('/pos/checkout', [
            'guest_name' => 'Tamu Owner',
            'guest_phone' => '081211114444',
            'transaction_date' => '2026-11-15',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertRedirect();

        $this->assertSame('2026-12-18', Transaction::latest('id')->firstOrFail()->paid_at->toDateString());
        $this->actingAs($owner)->get('/pos')->assertOk()->assertDontSee('Tanggal transaksi (fitur sementara)');
    }

    public function test_owner_can_edit_transaction_date_and_feature_can_be_disabled(): void
    {
        config(['features.backdate_enabled' => true]);
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $transaction = Transaction::factory()->create(['paid_at' => today()->setTime(14, 30)]);

        $this->actingAs($owner)->put("/manage/transactions/{$transaction->id}/date", [
            'paid_at' => '2026-12-01',
        ])->assertRedirect();

        $transaction->refresh();
        $this->assertSame('2026-12-01 14:30:00', $transaction->paid_at->format('Y-m-d H:i:s'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'transaction.date_updated']);

        $this->actingAs($owner)->put("/manage/transactions/{$transaction->id}/date", [
            'paid_at' => today()->addDay()->toDateString(),
        ])->assertSessionHasErrors('paid_at');

        config(['features.backdate_enabled' => false]);
        $this->actingAs($owner)->put("/manage/transactions/{$transaction->id}/date", [
            'paid_at' => '2026-12-02',
        ])->assertNotFound();
    }
}
