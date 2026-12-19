<?php

namespace Tests\Feature;

use App\Models\CashierShift;
use App\Models\Member;
use App\Models\Package;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftTest extends TestCase
{
    use RefreshDatabase;

    public function test_shift_can_only_be_opened_once_at_a_time(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)->post('/pos/shifts/open', ['opening_cash' => 500000])
            ->assertRedirect('/pos');

        $this->actingAs($cashier)->post('/pos/shifts/open', ['opening_cash' => 500000])
            ->assertSessionHasErrors('opening_cash');

        $this->assertSame(1, CashierShift::where('cashier_id', $cashier->id)->count());
    }

    public function test_closing_shift_computes_expected_cash_from_cash_paid_transactions(): void
    {
        $cashier = User::factory()->cashier()->create();
        $member = Member::factory()->create();
        $package = Package::factory()->duration()->create(['price' => 350000]);
        $product = Product::factory()->create(['price' => 10000, 'stock' => 5]);

        $this->actingAs($cashier)->post('/pos/shifts/open', ['opening_cash' => 500000]);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'member_id' => $member->id,
            'payment_method' => 'cash',
            'items' => [['item_type' => 'package', 'item_id' => $package->id, 'qty' => 1]],
        ]);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'payment_method' => 'qris',
            'items' => [['item_type' => 'product', 'item_id' => $product->id, 'qty' => 1]],
        ]);

        $this->actingAs($cashier)->post('/pos/shifts/close', [
            'closing_cash' => 850000,
            'note' => 'Tutup malam',
        ])->assertRedirect('/pos')->assertSessionHas('status');

        $this->assertStringContainsString('selisih', session('status'));

        $shift = CashierShift::firstOrFail();
        $this->assertNotNull($shift->closed_at);
        $this->assertSame(850000, $shift->expected_cash);
        $this->assertSame(850000, $shift->closing_cash);
        $this->assertSame('Tutup malam', $shift->note);
    }

    public function test_pos_checkout_is_rejected_after_shift_is_closed(): void
    {
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs($cashier)->post('/pos/shifts/open', ['opening_cash' => 0]);
        $this->actingAs($cashier)->post('/pos/shifts/close', ['closing_cash' => 0]);

        $this->actingAs($cashier)->post('/pos/checkout', [
            'payment_method' => 'cash',
            'items' => [['item_type' => 'product', 'item_id' => $product->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items');

        $this->assertSame(5, $product->fresh()->stock);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_other_cashier_is_blocked_from_pos_when_shift_belongs_to_someone_else(): void
    {
        $cashier = User::factory()->cashier()->create(['name' => 'Kasir Satu']);
        $otherCashier = User::factory()->cashier()->create(['name' => 'Kasir Dua']);
        $owner = User::factory()->owner()->create(['name' => 'Owner Gym', 'must_change_password' => false]);

        $this->actingAs($cashier)->post('/pos/shifts/open', ['opening_cash' => 100000])
            ->assertRedirect('/pos');

        $shift = CashierShift::firstOrFail();

        $this->actingAs($otherCashier)->get('/pos')
            ->assertRedirect('/pos/shifts')
            ->assertSessionHasErrors('shift');

        $this->assertStringContainsString('Kasir Satu', session('errors')->first('shift'));

        $this->actingAs($otherCashier)->get('/pos/shifts')
            ->assertOk()
            ->assertSee('Shift ini milik Kasir Satu')
            ->assertDontSee('Buka shift kasir')
            ->assertDontSee('Tutup Shift Kasir Satu');

        $this->actingAs($otherCashier)->post('/pos/shifts/open', ['opening_cash' => 50000])
            ->assertSessionHasErrors('opening_cash');

        $this->assertStringContainsString('Kasir Satu', session('errors')->first('opening_cash'));

        $this->actingAs($otherCashier)->post('/pos/shifts/close', [
            'shift_id' => $shift->id,
            'closing_cash' => 100000,
        ])->assertForbidden();

        $this->assertNull($shift->fresh()->closed_at);

        $this->actingAs($owner)->get('/pos')
            ->assertRedirect('/pos/shifts')
            ->assertSessionHasErrors('shift');

        $this->assertStringContainsString('Kasir Satu', session('errors')->first('shift'));

        $this->actingAs($owner)->get('/pos/shifts')
            ->assertOk()
            ->assertSee('Shift ini milik Kasir Satu')
            ->assertSee('Tutup Shift Kasir Satu');

        $this->actingAs($owner)->post('/pos/shifts/close', [
            'shift_id' => $shift->id,
            'closing_cash' => 100000,
            'note' => 'Ditutup owner',
        ])->assertRedirect('/pos/shifts');

        $shift->refresh();
        $this->assertNotNull($shift->closed_at);
        $this->assertSame(100000, $shift->expected_cash);
        $this->assertSame('Ditutup owner', $shift->note);
    }

    public function test_cashier_cannot_open_shift_or_access_pos_when_owner_shift_is_open(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Owner Pemilik', 'must_change_password' => false]);
        $cashier = User::factory()->cashier()->create(['name' => 'Kasir Biasa']);

        $this->actingAs($owner)->post('/pos/shifts/open', ['opening_cash' => 200000])
            ->assertRedirect('/pos');

        $this->actingAs($cashier)->get('/pos')
            ->assertRedirect('/pos/shifts')
            ->assertSessionHasErrors('shift');

        $this->assertStringContainsString('Owner Pemilik', session('errors')->first('shift'));

        $this->actingAs($cashier)->post('/pos/shifts/open', ['opening_cash' => 100000])
            ->assertSessionHasErrors('opening_cash');

        $this->assertSame(1, CashierShift::open()->count());
    }

    public function test_pos_redirects_to_shift_page_until_shift_is_open(): void
    {
        $cashier = User::factory()->cashier()->create();
        $package = Package::factory()->duration()->create(['price' => 350000]);

        $this->actingAs($cashier)->get('/pos')
            ->assertRedirect('/pos/shifts');

        $this->actingAs($cashier)->get('/pos/shifts')
            ->assertOk()
            ->assertSee('Buka shift kasir');

        $this->actingAs($cashier)->post('/pos/shifts/open', ['opening_cash' => 100000]);

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('Tutup shift')
            ->assertSee('Rp 100.000')
            ->assertSee($package->name);
    }

    public function test_inactive_package_is_not_shown_on_pos(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        Package::factory()->inactive()->create(['name' => 'Paket Rahasia Nonaktif']);
        Package::factory()->create(['name' => 'Paket Aktif']);

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('Paket Aktif')
            ->assertDontSee('Paket Rahasia Nonaktif');
    }

    public function test_member_search_returns_max_six_summaries(): void
    {
        $cashier = User::factory()->cashier()->create();

        foreach (range(1, 8) as $index) {
            Member::factory()->create(['name' => 'Budi '.$index, 'phone' => '08120000000'.$index]);
        }

        $response = $this->actingAs($cashier)->get('/pos/members/search?q=Bud')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'phone', 'status', 'has_active_membership']]]);

        $this->assertCount(6, $response->json('data'));
    }

    public function test_member_search_is_rate_limited(): void
    {
        $cashier = User::factory()->cashier()->create();
        Member::factory()->create(['name' => 'Budi']);

        for ($i = 0; $i < 60; $i++) {
            $this->actingAs($cashier)->get('/pos/members/search?q=Bud')->assertOk();
        }

        $this->actingAs($cashier)->get('/pos/members/search?q=Bud')->assertStatus(429);
    }
}
