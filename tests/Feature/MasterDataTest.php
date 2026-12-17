<?php

namespace Tests\Feature;

use App\Enums\PackageType;
use App\Enums\Role;
use App\Models\Member;
use App\Models\Membership;
use App\Models\Package;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_member_with_webp_photo(): void
    {
        $owner = $this->owner();
        $photo = UploadedFile::fake()->image('foto-asli.jpg', 1200, 900);

        $this->actingAs($owner)->post('/manage/members', [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'joined_at' => today()->toDateString(),
            'photo' => $photo,
        ])->assertRedirect();

        $member = Member::where('phone', '081234567890')->firstOrFail();

        $this->assertMatchesRegularExpression('/^OXY-\d{5}$/', $member->member_code);
        $this->assertStringEndsWith('.webp', $member->photo_path);
        Storage::disk('public')->assertExists($member->photo_path);

        $size = getimagesize(Storage::disk('public')->path($member->photo_path));
        $this->assertLessThanOrEqual(800, $size[0]);
        $this->assertLessThanOrEqual(800, $size[1]);

        Storage::disk('public')->delete($member->photo_path);
    }

    public function test_member_search_uses_prefix_matching(): void
    {
        $owner = $this->owner();
        Member::factory()->create(['name' => 'Budi Santoso', 'phone' => '081211111111']);
        Member::factory()->create(['name' => 'Andi Pratama', 'phone' => '081222222222']);

        $this->actingAs($owner)->get('/manage/members?search=Bud')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Andi Pratama');
    }

    public function test_member_status_is_computed_from_memberships(): void
    {
        $active = Member::factory()->create();
        Membership::factory()->state(['member_id' => $active->id])->create();

        $expiring = Member::factory()->create();
        Membership::factory()->state(['member_id' => $expiring->id])->expiringIn(3)->create();

        $expired = Member::factory()->create();
        Membership::factory()->state(['member_id' => $expired->id])->expired()->create();

        $this->assertSame('active', $active->membership_status);
        $this->assertSame('expiring', $expiring->membership_status);
        $this->assertSame('expired', $expired->membership_status);

        $this->assertTrue(Member::active()->pluck('id')->contains($active->id));
        $this->assertTrue(Member::expiring()->pluck('id')->contains($expiring->id));
        $this->assertTrue(Member::expired()->pluck('id')->contains($expired->id));
    }

    public function test_member_profile_shows_membership_payment_and_visit_history(): void
    {
        $owner = $this->owner();
        $member = Member::factory()->create();
        $membership = Membership::factory()->state(['member_id' => $member->id])->create();
        $transaction = Transaction::factory()->create([
            'code' => 'OXY-20261212-0777',
            'member_id' => $member->id,
            'cashier_id' => $owner->id,
        ]);
        Visit::factory()->create([
            'member_id' => $member->id,
            'membership_id' => $membership->id,
            'transaction_id' => $transaction->id,
            'cashier_id' => $owner->id,
        ]);

        $this->actingAs($owner)->get("/manage/members/{$member->id}")
            ->assertOk()
            ->assertSee('OXY-20261212-0777')
            ->assertSee($membership->package->name)
            ->assertSee('Kunjungan terakhir');
    }

    public function test_history_pages_survive_soft_deleted_package_and_cashier(): void
    {
        $owner = $this->owner();
        $cashier = User::factory()->cashier()->create(['name' => 'Kasir Lama']);
        $member = Member::factory()->create();
        $package = Package::factory()->create(['name' => 'Paket Lama']);
        $membership = Membership::factory()->state([
            'member_id' => $member->id,
            'package_id' => $package->id,
        ])->create();
        $transaction = Transaction::factory()->create([
            'code' => 'OXY-20261212-0888',
            'member_id' => $member->id,
            'cashier_id' => $cashier->id,
        ]);
        Visit::factory()->create([
            'member_id' => $member->id,
            'membership_id' => $membership->id,
            'transaction_id' => $transaction->id,
            'cashier_id' => $cashier->id,
        ]);

        $package->delete();
        $cashier->delete();

        $this->actingAs($owner)->get("/manage/members/{$member->id}")
            ->assertOk()
            ->assertSee('Paket Lama')
            ->assertSee('OXY-20261212-0888');

        $this->actingAs($owner)->get("/manage/transactions/{$transaction->id}")
            ->assertOk()
            ->assertSee('Kasir Lama')
            ->assertSee('OXY-20261212-0888');
    }

    public function test_member_list_filter_by_status(): void
    {
        $owner = $this->owner();

        $active = Member::factory()->create(['name' => 'Anggota Aktif']);
        Membership::factory()->state(['member_id' => $active->id])->create();

        $expired = Member::factory()->create(['name' => 'Anggota Kedaluwarsa']);
        Membership::factory()->state(['member_id' => $expired->id])->expired()->create();

        $this->actingAs($owner)->get('/manage/members?status=expired')
            ->assertOk()
            ->assertSee('Anggota Kedaluwarsa')
            ->assertDontSee('Anggota Aktif')
            ->assertDontSee('Freeze');
    }

    public function test_freeze_feature_is_removed_from_member_management(): void
    {
        $owner = $this->owner();
        $member = Member::factory()->create();
        $membership = Membership::factory()->state(['member_id' => $member->id])->create();

        $this->actingAs($owner)->get('/manage/members')
            ->assertOk()
            ->assertDontSee('Freeze');

        $this->actingAs($owner)->get("/manage/members/{$member->id}")
            ->assertOk()
            ->assertDontSee('Freeze')
            ->assertDontSee('Lepas freeze');

        $this->actingAs($owner)->post("/manage/memberships/{$membership->id}/freeze")->assertNotFound();
        $this->actingAs($owner)->post("/manage/memberships/{$membership->id}/unfreeze")->assertNotFound();
    }

    public function test_member_soft_delete_requires_reason(): void
    {
        $owner = $this->owner();
        $member = Member::factory()->create();

        $this->actingAs($owner)->delete("/manage/members/{$member->id}")
            ->assertSessionHasErrors('reason');

        $this->actingAs($owner)->delete("/manage/members/{$member->id}", ['reason' => 'Pindah kota'])
            ->assertRedirect('/manage/members');

        $this->assertSoftDeleted('members', ['id' => $member->id]);
    }

    public function test_package_validation_per_type(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post('/manage/packages', [
            'name' => 'Bulanan',
            'type' => PackageType::DURATION->value,
            'price' => 350000,
            'is_active' => '1',
        ])->assertSessionHasErrors('duration_days');

        $this->actingAs($owner)->post('/manage/packages', [
            'name' => 'Kuota 10',
            'type' => PackageType::VISIT_PACK->value,
            'visit_quota' => 10,
            'price' => 250000,
            'is_active' => '1',
        ])->assertSessionHasErrors('valid_days');

        $this->actingAs($owner)->post('/manage/packages', [
            'name' => 'Kunjungan Harian',
            'type' => PackageType::SINGLE_VISIT->value,
            'price' => 30000,
            'is_active' => '1',
        ])->assertRedirect('/manage/packages');

        $single = Package::where('name', 'Kunjungan Harian')->firstOrFail();
        $this->assertSame(1, $single->visit_quota);
        $this->assertNull($single->duration_days);
        $this->assertNull($single->valid_days);
    }

    public function test_product_stock_cannot_be_negative(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post('/manage/products', [
            'name' => 'Handuk',
            'price' => 35000,
            'stock' => -1,
        ])->assertSessionHasErrors('stock');

        $this->actingAs($owner)->post('/manage/products', [
            'name' => 'Handuk',
            'price' => 35000,
            'stock' => 10,
        ])->assertRedirect('/manage/products');

        $product = Product::where('name', 'Handuk')->firstOrFail();

        $this->actingAs($owner)->put("/manage/products/{$product->id}", [
            'name' => 'Handuk',
            'price' => 35000,
            'stock' => -5,
        ])->assertSessionHasErrors('stock');

        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_member_photo_rejects_non_image_and_oversized_files(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post('/manage/members', [
            'name' => 'Foto Salah',
            'phone' => '081200000099',
            'joined_at' => today()->toDateString(),
            'photo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('photo');

        $this->actingAs($owner)->post('/manage/members', [
            'name' => 'Foto Besar',
            'phone' => '081200000098',
            'joined_at' => today()->toDateString(),
            'photo' => UploadedFile::fake()->image('besar.jpg')->size(3000),
        ])->assertSessionHasErrors('photo');

        $this->assertDatabaseMissing('members', ['name' => 'Foto Salah']);
        $this->assertDatabaseMissing('members', ['name' => 'Foto Besar']);
    }

    public function test_non_owner_cannot_manage_master_data(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)->get('/manage/members')->assertForbidden();
        $this->actingAs($cashier)->get('/manage/packages')->assertForbidden();
        $this->actingAs($cashier)->get('/manage/products')->assertForbidden();
    }

    private function owner(): User
    {
        return User::factory()->create([
            'role' => Role::OWNER,
            'must_change_password' => false,
        ]);
    }
}
