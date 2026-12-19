<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Models\CashierShift;
use App\Models\Member;
use App\Models\Membership;
use App\Models\Package;
use App\Models\Product;
use App\Models\Trainer;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
            ->assertSee('Rp 10.000')
            ->assertSee('Batalkan transaksi');
    }

    public function test_cashier_can_view_other_cashier_transaction_detail(): void
    {
        $cashier = User::factory()->cashier()->create();
        $otherCashier = User::factory()->cashier()->create();
        $transaction = Transaction::factory()->create([
            'cashier_id' => $otherCashier->id,
            'code' => 'OXY-OTHER-DETAIL-0001',
            'paid_at' => today()->subDay(),
        ]);

        $this->actingAs($cashier)->get("/pos/transactions/{$transaction->id}")
            ->assertOk()
            ->assertSee('OXY-OTHER-DETAIL-0001');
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

    public function test_drop_in_requires_guest_name_but_phone_is_optional(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $singleVisit = Package::factory()->singleVisit()->create();

        $this->actingAs($cashier)->post('/pos/checkout', [
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $singleVisit->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('transactions', 0);

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('HP tamu (opsional)');

        $this->actingAs($cashier)->post('/pos/checkout', [
            'guest_name' => 'Tamu Tanpa HP',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $singleVisit->id, 'qty' => 1]],
        ])->assertRedirect(route('pos.index'));

        $transaction = Transaction::firstOrFail();
        $this->assertSame('Tamu Tanpa HP', $transaction->guest_name);
        $this->assertNull($transaction->guest_phone);
        $this->assertDatabaseHas('visits', [
            'transaction_id' => $transaction->id,
            'guest_name' => 'Tamu Tanpa HP',
            'guest_phone' => null,
        ]);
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

    public function test_guest_visit_cannot_be_converted_without_purchasing_gym_package(): void
    {
        $this->assertFalse(Route::has('pos.visits.convert'));
    }

    public function test_member_is_created_active_when_buying_minimum_monthly_gym_package(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $package = Package::factory()->duration(30)->create(['name' => 'Bulanan', 'price' => 350000]);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'guest_name' => 'Budi Baru',
            'guest_phone' => '081299990000',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertRedirect(route('pos.index'));

        $member = Member::where('phone', '081299990000')->firstOrFail();

        $this->assertSame('Budi Baru', $member->name);
        $this->assertSame('active', $member->membership_status);
        $this->assertDatabaseHas('memberships', [
            'member_id' => $member->id,
            'package_id' => $package->id,
            'visits_remaining' => null,
        ]);

        $transaction = Transaction::firstOrFail();
        $this->assertSame($member->id, $transaction->member_id);
        $this->assertNull($transaction->guest_name);
        $this->assertDatabaseHas('activity_logs', ['action' => 'member.created']);
    }

    public function test_new_member_checkout_phone_is_optional_and_can_be_added_later(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $package = Package::factory()->duration(30)->create(['name' => 'Bulanan', 'price' => 350000]);

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('Nomor HP calon member (opsional)');

        $this->actingAs($cashier)->post('/pos/checkout', [
            'guest_name' => 'Member Tanpa HP',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertRedirect(route('pos.index'));

        $member = Member::where('name', 'Member Tanpa HP')->firstOrFail();
        $this->assertNull($member->phone);
        $this->assertSame('active', $member->membership_status);

        $this->actingAs($cashier)->put("/manage/members/{$member->id}", [
            'name' => 'Member Tanpa HP',
            'phone' => '081277778888',
            'joined_at' => today()->toDateString(),
        ])->assertRedirect("/manage/members/{$member->id}");

        $this->assertSame('081277778888', $member->fresh()->phone);
    }

    public function test_new_member_checkout_shows_account_modal_after_success(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $package = Package::factory()->duration(30)->create(['name' => 'Bulanan', 'price' => 350000]);

        $response = $this->actingAs($cashier)->followingRedirects()->post('/pos/checkout', [
            'guest_name' => 'Budi Baru',
            'guest_phone' => '081299990000',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ]);

        $member = Member::where('phone', '081299990000')->firstOrFail();

        $response->assertOk()
            ->assertSee('Pembayaran Berhasil')
            ->assertSee('Lanjut Isi Username & Password', false)
            ->assertSee('Buat Username & Password Member')
            ->assertSee('Budi Baru')
            ->assertSee(route('pos.transactions.member-account', Transaction::firstOrFail()), false);

        $this->assertNull($member->user_id);
    }

    public function test_pending_member_account_modal_reappears_after_pos_reload(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $package = Package::factory()->duration(30)->create(['name' => 'Bulanan', 'price' => 350000]);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'guest_name' => 'Budi Baru',
            'guest_phone' => '081299990000',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertRedirect(route('pos.index'));

        $transaction = Transaction::firstOrFail();

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('Pembayaran Berhasil');

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertDontSee('Pembayaran Berhasil')
            ->assertSee('Buat Username & Password Member')
            ->assertSee('Budi Baru')
            ->assertSee(route('pos.transactions.member-account', $transaction), false);
    }

    public function test_cashier_can_complete_new_member_account_after_checkout(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $package = Package::factory()->duration(30)->create(['name' => 'Bulanan', 'price' => 350000]);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'guest_name' => 'Budi Baru',
            'guest_phone' => '081299990000',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertRedirect(route('pos.index'));

        $transaction = Transaction::firstOrFail();
        $member = $transaction->member;

        $this->actingAs($cashier)->post("/pos/transactions/{$transaction->id}/member-account", [
            'username' => 'Budi.Baru',
            'password' => 'budi12345',
        ])->assertRedirect(route('pos.index'));

        $member->refresh();
        $user = $member->user;

        $this->assertNotNull($user);
        $this->assertSame('budi.baru', $user->username);
        $this->assertSame('Budi Baru', $user->name);
        $this->assertSame(Role::MEMBER, $user->role);
        $this->assertTrue(Hash::check('budi12345', $user->password));
        $this->assertFalse($user->must_change_password);
        $this->assertStringEndsWith('@members.oxygym.local', $user->email);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'member.account_created',
            'subject_id' => $member->id,
        ]);
    }

    public function test_member_account_username_must_be_unique_and_requires_valid_password(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $package = Package::factory()->duration(30)->create(['name' => 'Bulanan']);

        User::factory()->create(['username' => 'budi.baru', 'role' => Role::MEMBER]);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'guest_name' => 'Budi Baru',
            'guest_phone' => '081299990000',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertRedirect(route('pos.index'));

        $transaction = Transaction::firstOrFail();
        $member = $transaction->member;

        $this->actingAs($cashier)
            ->from('/pos')
            ->followingRedirects()
            ->post("/pos/transactions/{$transaction->id}/member-account", [
                'account_transaction_id' => $transaction->id,
                'account_member_name' => $member->name,
                'username' => 'BUDI.BARU',
                'password' => 'budi12345',
            ])
            ->assertOk()
            ->assertSee('Username sudah digunakan.')
            ->assertSee('name="account_transaction_id"', false)
            ->assertSee('Buat Username & Password Member');

        $this->actingAs($cashier)->post("/pos/transactions/{$transaction->id}/member-account", [
            'username' => 'budi.lain',
            'password' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertNull($member->fresh()->user_id);
    }

    public function test_only_owning_cashier_or_owner_can_complete_member_account_once(): void
    {
        $cashier = User::factory()->cashier()->create();
        $otherCashier = User::factory()->cashier()->create();
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $package = Package::factory()->duration(30)->create(['name' => 'Bulanan']);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'guest_name' => 'Budi Baru',
            'guest_phone' => '081299990000',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertRedirect(route('pos.index'));

        $transaction = Transaction::firstOrFail();

        $this->actingAs($otherCashier)->post("/pos/transactions/{$transaction->id}/member-account", [
            'username' => 'budi.curang',
            'password' => 'budi12345',
        ])->assertForbidden();

        $this->actingAs($owner)->post("/pos/transactions/{$transaction->id}/member-account", [
            'username' => 'budi.owner',
            'password' => 'budi12345',
        ])->assertRedirect(route('pos.index'));

        $this->actingAs($owner)->post("/pos/transactions/{$transaction->id}/member-account", [
            'username' => 'budi.kedua',
            'password' => 'budi12345',
        ])->assertSessionHasErrors('username');

        $this->assertDatabaseHas('users', ['username' => 'budi.owner']);
        $this->assertDatabaseMissing('users', ['username' => 'budi.curang']);
        $this->assertDatabaseMissing('users', ['username' => 'budi.kedua']);
    }

    public function test_duration_package_under_one_month_cannot_register_new_member(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $package = Package::factory()->duration(14)->create(['name' => 'Dua Minggu']);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'guest_name' => 'Bukan Member',
            'guest_phone' => '081288880000',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseMissing('members', ['phone' => '081288880000']);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_package_with_auto_member_disabled_requires_existing_member(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $package = Package::factory()->duration(30)->create([
            'name' => 'Bulanan Tanpa Auto Member',
            'auto_register_member' => false,
        ]);

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('locked_without_member', false)
            ->assertSee('Perlu member');

        $this->actingAs($cashier)->post('/pos/checkout', [
            'guest_name' => 'Tidak Boleh Jadi Member',
            'guest_phone' => '081288887777',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('members', 0);
        $this->assertDatabaseCount('transactions', 0);

        $member = Member::factory()->create();
        $this->actingAs($cashier)->post('/pos/checkout', [
            'member_id' => $member->id,
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertRedirect(route('pos.index'));

        $this->assertDatabaseHas('memberships', [
            'member_id' => $member->id,
            'package_id' => $package->id,
        ]);
    }

    public function test_package_with_auto_member_enabled_registers_new_member(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $package = Package::factory()->duration(14)->create([
            'name' => 'Dua Minggu Otomatis',
            'auto_register_member' => true,
        ]);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'guest_name' => 'Member Otomatis',
            'guest_phone' => '081288886666',
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ])->assertRedirect(route('pos.index'));

        $member = Member::where('name', 'Member Otomatis')->firstOrFail();
        $this->assertSame('081288886666', $member->phone);
        $this->assertDatabaseHas('memberships', [
            'member_id' => $member->id,
            'package_id' => $package->id,
        ]);
    }

    public function test_pt_package_requires_qualifying_gym_package_in_cart_or_active_membership(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $member = Member::factory()->create();
        $trainer = Trainer::factory()->create(['is_active' => true]);
        $ptPackage = Package::factory()->ptSession(8)->create(['name' => 'Sesi PT 8x']);
        $monthly = Package::factory()->duration(30)->create(['name' => 'Bulanan']);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $ptPackage->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('member_trainer', 0);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'payment_method' => 'cash',
            'items' => [
                ['item_type' => 'package', 'item_id' => $monthly->id, 'qty' => 1],
                ['item_type' => 'package', 'item_id' => $ptPackage->id, 'qty' => 1],
            ],
        ])->assertRedirect(route('pos.index'));

        $this->assertDatabaseHas('memberships', ['member_id' => $member->id, 'package_id' => $monthly->id]);
        $this->assertDatabaseHas('memberships', ['member_id' => $member->id, 'package_id' => $ptPackage->id]);
        $this->assertDatabaseHas('member_trainer', [
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'ended_at' => null,
        ]);
    }

    public function test_active_gym_member_can_buy_pt_package_and_trainer_is_assigned_from_pos(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $member = Member::factory()->create();
        $gymPackage = Package::factory()->duration(30)->create();
        Membership::factory()->state([
            'member_id' => $member->id,
            'package_id' => $gymPackage->id,
        ])->create();
        $trainer = Trainer::factory()->create(['is_active' => true]);
        $ptPackage = Package::factory()->ptSession(8)->create();

        $this->actingAs($cashier)->post('/pos/checkout', [
            'member_id' => $member->id,
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $ptPackage->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items');

        $this->actingAs($cashier)->post('/pos/checkout', [
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $ptPackage->id, 'qty' => 1]],
        ])->assertRedirect(route('pos.index'));

        $this->assertDatabaseHas('memberships', ['member_id' => $member->id, 'package_id' => $ptPackage->id]);
        $this->assertDatabaseHas('member_trainer', [
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'ended_at' => null,
        ]);
    }

    public function test_pos_catalog_separates_gym_pt_and_products_and_uses_package_trainer(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $trainer = Trainer::factory()->create(['name' => 'PT Khusus', 'is_active' => true]);
        $gymPackage = Package::factory()->duration(30)->create(['name' => 'Bulanan Gym']);
        $ptPackage = Package::factory()->ptSession(5)->create([
            'name' => 'Paket PT Khusus',
            'price' => 700000,
            'trainer_id' => $trainer->id,
        ]);
        Product::factory()->create(['name' => 'Air Mineral']);
        $member = Member::factory()->create();
        Membership::factory()->state(['member_id' => $member->id, 'package_id' => $gymPackage->id])->create();

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('Paket Gym')
            ->assertSee('Paket PT')
            ->assertSee('Bulanan Gym')
            ->assertSee('Paket PT Khusus')
            ->assertSee('PT Khusus · 5 sesi');

        $this->actingAs($cashier)->post('/pos/checkout', [
            'member_id' => $member->id,
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $ptPackage->id, 'qty' => 1]],
        ])->assertRedirect(route('pos.index'));

        $this->assertDatabaseHas('memberships', ['member_id' => $member->id, 'package_id' => $ptPackage->id]);
        $this->assertDatabaseHas('member_trainer', [
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'ended_at' => null,
        ]);
    }

    public function test_pos_rejects_pt_packages_from_different_trainers_in_one_transaction(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        $trainerA = Trainer::factory()->create(['is_active' => true]);
        $trainerB = Trainer::factory()->create(['is_active' => true]);
        $gymPackage = Package::factory()->duration(30)->create();
        $ptA = Package::factory()->ptSession(5)->create(['trainer_id' => $trainerA->id]);
        $ptB = Package::factory()->ptSession(5)->create(['trainer_id' => $trainerB->id]);
        $member = Member::factory()->create();
        Membership::factory()->state(['member_id' => $member->id, 'package_id' => $gymPackage->id])->create();

        $this->actingAs($cashier)->post('/pos/checkout', [
            'member_id' => $member->id,
            'payment_method' => 'cash',
            'items' => [
                ['item_type' => 'package', 'item_id' => $ptA->id, 'qty' => 1],
                ['item_type' => 'package', 'item_id' => $ptB->id, 'qty' => 1],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_member_search_marks_pt_eligibility(): void
    {
        $cashier = User::factory()->cashier()->create();
        $eligible = Member::factory()->create(['name' => 'Budi Eligible', 'phone' => '081211110000']);
        Membership::factory()->state(['member_id' => $eligible->id])->create();
        $ineligible = Member::factory()->create(['name' => 'Budi Belum', 'phone' => '081211110001']);

        $this->actingAs($cashier)->get('/pos/members/search?q=Budi')
            ->assertOk()
            ->assertJsonFragment(['id' => $eligible->id, 'has_qualifying_membership' => true])
            ->assertJsonFragment(['id' => $ineligible->id, 'has_qualifying_membership' => false]);
    }

    public function test_cashier_and_owner_can_void_and_restore_stock_and_membership(): void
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
        ])->assertRedirect();

        $transaction->refresh();
        $this->assertSame(TransactionStatus::VOID, $transaction->status);
        $this->assertSame($cashier->id, $transaction->voided_by);
        $this->assertSame('Tes kasir', $transaction->void_reason);
        $this->assertSame(5, $product->fresh()->stock);

        $membership = Membership::where('transaction_id', $transaction->id)->firstOrFail();
        $this->assertSame(MembershipStatus::VOID, $membership->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'transaction.voided']);

        $second = Transaction::factory()->create([
            'cashier_id' => $cashier->id,
            'status' => TransactionStatus::PAID,
            'paid_at' => now(),
        ]);

        $this->actingAs($owner)->post("/pos/transactions/{$second->id}/void", [
            'reason' => 'Koreksi owner',
        ])->assertRedirect();

        $this->assertSame(TransactionStatus::VOID, $second->fresh()->status);
        $this->assertSame($owner->id, $second->fresh()->voided_by);
    }

    public function test_packages_requiring_existing_member_are_locked_until_member_selected(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        Package::factory()->visitPack(10)->create(['name' => 'Paket 10 Kunjungan']);
        Package::factory()->duration(30)->create(['name' => 'Bulanan']);

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('isPackageLocked', false)
            ->assertSee('Perlu member')
            ->assertSee('locked_without_member', false);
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

    public function test_pos_page_marks_checkout_action_and_has_no_cashier_check_in(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        Package::factory()->create();
        Product::factory()->create();

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('data-action="checkout"', false)
            ->assertDontSee('data-action="check-in"', false)
            ->assertDontSee('Cek-in', false);
    }

    private function memberWithDuration(): Member
    {
        $member = Member::factory()->create();
        Membership::factory()->state(['member_id' => $member->id])->create();

        return $member;
    }
}
