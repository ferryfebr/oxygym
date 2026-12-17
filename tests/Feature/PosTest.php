<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Enums\TransactionStatus;
use App\Models\CashierShift;
use App\Models\Member;
use App\Models\Membership;
use App\Models\Package;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PosTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_requires_an_open_shift(): void
    {
        $cashier = User::factory()->cashier()->create();
        $member = Member::factory()->create();
        $package = Package::factory()->duration()->create();

        $this->actingAs($cashier)->post('/pos/checkout', [
            'member_id' => $member->id,
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_checkout_creates_snapshot_membership_and_uses_server_prices(): void
    {
        $cashier = User::factory()->cashier()->create();
        $shift = CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $member = Member::factory()->create();
        $package = Package::factory()->duration(30)->create(['name' => 'Bulanan', 'price' => 350000]);
        $product = Product::factory()->create(['name' => 'Air Mineral', 'price' => 5000, 'stock' => 10]);

        $response = $this->actingAs($cashier)->post('/pos/checkout', [
            'member_id' => $member->id,
            'payment_method' => 'qris',
            'discount' => 50000,
            'items' => [
                ['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1, 'price' => 1],
                ['item_type' => 'product', 'item_id' => $product->id, 'qty' => 2, 'price' => 1],
            ],
        ]);

        $transaction = Transaction::firstOrFail();
        $response->assertRedirect(route('pos.index'));
        $response->assertSessionHas('checkout_success', fn ($success) => $success['code'] === $transaction->code);

        $this->assertMatchesRegularExpression('/^OXY-\d{8}-\d{4}$/', $transaction->code);
        $this->assertSame(360000, $transaction->subtotal);
        $this->assertSame(50000, $transaction->discount);
        $this->assertSame(310000, $transaction->total);
        $this->assertSame($shift->id, $transaction->shift_id);
        $this->assertSame($cashier->id, $transaction->cashier_id);

        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->id,
            'name_snapshot' => 'Bulanan',
            'price_snapshot' => 350000,
            'qty' => 1,
            'line_total' => 350000,
        ]);
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->id,
            'name_snapshot' => 'Air Mineral',
            'price_snapshot' => 5000,
            'qty' => 2,
            'line_total' => 10000,
        ]);

        $this->assertSame(8, $product->fresh()->stock);
        $this->assertDatabaseHas('memberships', [
            'member_id' => $member->id,
            'package_id' => $package->id,
            'transaction_id' => $transaction->id,
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'transaction.created']);
    }

    public function test_discount_is_clamped_to_subtotal(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $member = Member::factory()->create();
        $package = Package::factory()->duration()->create(['price' => 350000]);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'member_id' => $member->id,
            'payment_method' => 'cash',
            'discount' => 999999,
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertRedirect();

        $transaction = Transaction::firstOrFail();
        $this->assertSame(350000, $transaction->discount);
        $this->assertSame(0, $transaction->total);
    }

    public function test_payment_uses_confirmation_and_success_modals_without_receipt(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $member = Member::factory()->create();
        $package = Package::factory()->duration()->create(['name' => 'Bulanan', 'price' => 350000]);

        $pos = $this->actingAs($cashier)->get('/pos');
        $pos->assertOk()
            ->assertSee('Konfirmasi Pembayaran')
            ->assertSee('confirm-checkout', false)
            ->assertDontSee('Cetak struk')
            ->assertDontSee('/pos/receipt');

        $response = $this->actingAs($cashier)->followingRedirects()->post('/pos/checkout', [
            'member_id' => $member->id,
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ]);

        $transaction = Transaction::firstOrFail();

        $response->assertOk()
            ->assertSee('Pembayaran Berhasil')
            ->assertSee($transaction->code)
            ->assertSee('Rp 350.000')
            ->assertDontSee('Cetak struk');

        $this->assertFalse(Route::has('pos.receipt'));
    }

    public function test_cashier_can_view_transaction_detail_with_items(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $member = Member::factory()->create(['name' => 'Member Detail']);
        $package = Package::factory()->duration()->create(['name' => 'Bulanan', 'price' => 350000]);
        $product = Product::factory()->create(['name' => 'Air Mineral', 'price' => 5000, 'stock' => 10]);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'member_id' => $member->id,
            'payment_method' => 'cash',
            'items' => [
                ['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1],
                ['item_type' => 'product', 'item_id' => $product->id, 'qty' => 2],
            ],
        ]);

        $transaction = Transaction::firstOrFail();

        $this->actingAs($cashier)->get('/pos/transactions')
            ->assertOk()
            ->assertSee('Detail')
            ->assertSee(route('pos.transactions.show', $transaction), false);

        $this->actingAs($cashier)->get("/pos/transactions/{$transaction->id}")
            ->assertOk()
            ->assertSee('Detail Transaksi')
            ->assertSee('Pesanan / Item yang Dibeli')
            ->assertSee('Bulanan')
            ->assertSee('Air Mineral')
            ->assertSee('Member Detail')
            ->assertSee('Rp 350.000')
            ->assertSee('Rp 10.000');
    }

    public function test_cashier_cannot_view_other_cashier_transaction_detail(): void
    {
        $cashier = User::factory()->cashier()->create();
        $otherCashier = User::factory()->cashier()->create();
        $transaction = Transaction::factory()->create([
            'cashier_id' => $otherCashier->id,
            'paid_at' => now(),
        ]);

        $this->actingAs($cashier)->get("/pos/transactions/{$transaction->id}")->assertForbidden();
    }

    public function test_drop_in_guest_checkout_creates_visit(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $singleVisit = Package::factory()->singleVisit()->create();

        $this->actingAs($cashier)->post('/pos/checkout', [
            'guest_name' => 'Tamu Drop In',
            'guest_phone' => '081299999999',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $singleVisit->id, 'qty' => 2]],
        ])->assertRedirect();

        $transaction = Transaction::firstOrFail();
        $this->assertNull($transaction->member_id);
        $this->assertSame('Tamu Drop In', $transaction->guest_name);
        $this->assertSame(2, Visit::where('transaction_id', $transaction->id)->count());
        $this->assertDatabaseHas('visits', [
            'transaction_id' => $transaction->id,
            'guest_name' => 'Tamu Drop In',
            'guest_phone' => '081299999999',
        ]);
    }

    public function test_drop_in_requires_guest_identity(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $singleVisit = Package::factory()->singleVisit()->create();

        $this->actingAs($cashier)->post('/pos/checkout', [
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $singleVisit->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_product_only_sale_does_not_require_guest_or_member(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $product = Product::factory()->create(['stock' => 3]);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'payment_method' => 'cash',
            'items' => [['item_type' => 'product', 'item_id' => $product->id, 'qty' => 2]],
        ])->assertRedirect();

        $this->assertDatabaseCount('visits', 0);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_guest_visit_can_be_converted_to_member(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $singleVisit = Package::factory()->singleVisit()->create();

        $this->actingAs($cashier)->post('/pos/checkout', [
            'guest_name' => 'Tamu Lama',
            'guest_phone' => '081277777777',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $singleVisit->id, 'qty' => 1]],
        ]);

        $visit = Visit::firstOrFail();

        $this->actingAs($cashier)->post("/pos/visits/{$visit->id}/convert", [
            'name' => 'Tamu Lama',
            'phone' => '081277777777',
        ])->assertRedirect();

        $visit->refresh();
        $this->assertNotNull($visit->member_id);
        $this->assertNull($visit->guest_name);

        $member = Member::findOrFail($visit->member_id);
        $this->assertSame('Tamu Lama', $member->name);
        $this->assertSame('081277777777', $member->phone);
    }

    public function test_void_requires_management_and_restores_stock_and_membership(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $member = Member::factory()->create();
        $package = Package::factory()->duration()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'member_id' => $member->id,
            'payment_method' => 'cash',
            'items' => [
                ['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1],
                ['item_type' => 'product', 'item_id' => $product->id, 'qty' => 2],
            ],
        ]);

        $transaction = Transaction::firstOrFail();
        $this->assertSame(3, $product->fresh()->stock);

        $this->actingAs($cashier)->post("/pos/transactions/{$transaction->id}/void", [
            'reason' => 'Tes kasir',
        ])->assertForbidden();

        $this->actingAs($owner)->post("/pos/transactions/{$transaction->id}/void", [
            'reason' => 'Salah input paket',
        ])->assertRedirect();

        $transaction->refresh();
        $this->assertSame(TransactionStatus::VOID, $transaction->status);
        $this->assertSame($owner->id, $transaction->voided_by);
        $this->assertSame('Salah input paket', $transaction->void_reason);
        $this->assertSame(5, $product->fresh()->stock);

        $membership = Membership::where('transaction_id', $transaction->id)->firstOrFail();
        $this->assertSame(MembershipStatus::VOID, $membership->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'transaction.voided']);
    }

    public function test_void_requires_reason(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $transaction = Transaction::factory()->create();

        $this->actingAs($owner)->post("/pos/transactions/{$transaction->id}/void")
            ->assertSessionHasErrors('reason');
    }

    public function test_checkout_password_is_not_trusted_from_client_total(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $member = Member::factory()->create();
        $package = Package::factory()->duration()->create(['price' => 350000]);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'member_id' => $member->id,
            'payment_method' => 'cash',
            'subtotal' => 1,
            'total' => 1,
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ]);

        $this->assertSame(350000, Transaction::firstOrFail()->total);
    }

    public function test_duplicate_product_lines_cannot_make_stock_negative(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $product = Product::factory()->create(['stock' => 10]);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'payment_method' => 'cash',
            'items' => [
                ['item_type' => 'product', 'item_id' => $product->id, 'qty' => 6],
                ['item_type' => 'product', 'item_id' => $product->id, 'qty' => 6],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_pos_page_marks_check_in_and_checkout_actions(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        Package::factory()->create();
        Product::factory()->create();

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('data-action="check-in"', false)
            ->assertSee('data-action="checkout"', false);
    }

    private function memberWithDuration(): Member
    {
        $member = Member::factory()->create();
        Membership::factory()->state(['member_id' => $member->id])->create();

        return $member;
    }
}
