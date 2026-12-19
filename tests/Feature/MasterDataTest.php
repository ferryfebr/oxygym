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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_photo_input_is_removed_from_member_management(): void
    {
        $owner = $this->owner();
        $member = Member::factory()->create(['name' => 'Tanpa Foto']);

        $this->actingAs($owner)->get("/manage/members/{$member->id}/edit")
            ->assertOk()
            ->assertDontSee('name="photo"', false)
            ->assertDontSee('type="file"', false)
            ->assertDontSee('Foto (jpg, png, webp')
            ->assertSee('Username login member');

        $this->actingAs($owner)->get("/manage/members/{$member->id}")
            ->assertOk()
            ->assertSee('Tanpa Foto')
            ->assertDontSee('alt="Foto');

        $this->actingAs($owner)->put("/manage/members/{$member->id}", [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'joined_at' => today()->toDateString(),
            'username' => 'budi.santoso',
            'password' => 'budi12345',
        ])->assertRedirect("/manage/members/{$member->id}");

        $member->refresh();

        $this->assertSame('Budi Santoso', $member->name);
        $this->assertMatchesRegularExpression('/^OXY-\d{5}$/', $member->member_code);
        $this->assertNull($member->photo_path);
        $this->assertNotNull($member->user_id);
    }

    public function test_member_cannot_be_created_manually_from_management(): void
    {
        $owner = $this->owner();

        $this->assertFalse(Route::has('manage.members.create'));
        $this->assertFalse(Route::has('manage.members.store'));

        $this->actingAs($owner)->get('/manage/members/create')->assertNotFound();
        $this->actingAs($owner)->get('/manage/members')->assertOk()->assertDontSee('Tambah member');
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

        $withoutPackage = Member::factory()->create();

        $this->assertSame('active', $active->membership_status);
        $this->assertSame('expiring', $expiring->membership_status);
        $this->assertSame('expired', $expired->membership_status);
        $this->assertSame('not_member', $withoutPackage->membership_status);

        $this->assertTrue(Member::active()->pluck('id')->contains($active->id));
        $this->assertTrue(Member::expiring()->pluck('id')->contains($expiring->id));
        $this->assertTrue(Member::expired()->pluck('id')->contains($expired->id));
        $this->assertFalse(Member::expired()->pluck('id')->contains($withoutPackage->id));
        $this->assertTrue(Member::notMember()->pluck('id')->contains($withoutPackage->id));
        $this->assertFalse(Member::notMember()->pluck('id')->contains($expired->id));
    }

    public function test_expiring_member_threshold_is_five_days(): void
    {
        $expiring = Member::factory()->create();
        Membership::factory()->state([
            'member_id' => $expiring->id,
            'start_date' => today()->subDays(10),
            'end_date' => today()->addDays(5),
        ])->create();

        $stillActive = Member::factory()->create();
        Membership::factory()->state([
            'member_id' => $stillActive->id,
            'start_date' => today()->subDays(10),
            'end_date' => today()->addDays(6),
        ])->create();

        $this->assertSame('expiring', $expiring->membership_status);
        $this->assertSame('active', $stillActive->membership_status);
        $this->assertTrue(Member::expiring()->pluck('id')->contains($expiring->id));
        $this->assertFalse(Member::expiring()->pluck('id')->contains($stillActive->id));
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

        $notMember = Member::factory()->create(['name' => 'Anggota Belum Member']);

        $this->actingAs($owner)->get('/manage/members?status=expired')
            ->assertOk()
            ->assertSee('Anggota Kedaluwarsa')
            ->assertDontSee('Anggota Aktif')
            ->assertDontSee('Anggota Belum Member')
            ->assertDontSee('Freeze');

        $this->actingAs($owner)->get('/manage/members?status=not_member')
            ->assertOk()
            ->assertSee('Anggota Belum Member')
            ->assertSee('BELUM MEMBER')
            ->assertSee('Belum member 1')
            ->assertDontSee('Anggota Aktif')
            ->assertDontSee('Anggota Kedaluwarsa');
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

    public function test_owner_can_toggle_auto_member_on_package_create_and_update(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->get('/manage/packages/create')
            ->assertOk()
            ->assertSee('Otomatis jadi member setelah checkout');

        $this->actingAs($owner)->post('/manage/packages', [
            'name' => 'Bulanan Otomatis',
            'type' => PackageType::DURATION->value,
            'duration_days' => 30,
            'price' => 350000,
            'is_active' => '1',
            'auto_register_member' => '1',
        ])->assertRedirect('/manage/packages');

        $package = Package::where('name', 'Bulanan Otomatis')->firstOrFail();
        $this->assertTrue($package->auto_register_member);

        $this->actingAs($owner)->get("/manage/packages/{$package->id}/edit")
            ->assertOk()
            ->assertSee('Otomatis jadi member setelah checkout');

        $this->actingAs($owner)->put("/manage/packages/{$package->id}", [
            'name' => 'Bulanan Otomatis',
            'type' => PackageType::DURATION->value,
            'duration_days' => 30,
            'price' => 350000,
            'is_active' => '1',
        ])->assertRedirect('/manage/packages');

        $this->assertFalse($package->fresh()->auto_register_member);

        $this->actingAs($owner)->put("/manage/packages/{$package->id}", [
            'name' => 'Bulanan Otomatis',
            'type' => PackageType::DURATION->value,
            'duration_days' => 30,
            'price' => 350000,
            'is_active' => '1',
            'auto_register_member' => '1',
        ])->assertRedirect('/manage/packages');

        $this->assertTrue($package->fresh()->auto_register_member);
        $this->assertDatabaseHas('activity_logs', ['action' => 'package.updated']);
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

    public function test_non_owner_cannot_manage_master_data(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)->get('/manage/dashboard')->assertForbidden();
        $this->actingAs($cashier)->get('/manage/packages')->assertForbidden();
        $this->actingAs($cashier)->get('/manage/products')->assertForbidden();
        $this->actingAs($cashier)->get('/manage/trainers')->assertForbidden();
    }

    public function test_cashier_can_view_and_update_member_but_cannot_delete_or_change_credentials(): void
    {
        $cashier = User::factory()->cashier()->create();
        $memberUser = User::factory()->create([
            'name' => 'Nama Lama',
            'username' => 'nama.lama',
            'email' => 'nama.lama@example.test',
            'password' => 'password',
            'role' => Role::MEMBER,
        ]);
        $member = Member::factory()->create([
            'name' => 'Nama Lama',
            'phone' => '081200000001',
            'user_id' => $memberUser->id,
        ]);

        $this->actingAs($cashier)->get('/manage/members')
            ->assertOk()
            ->assertSee('Nama Lama')
            ->assertDontSee('Hapus dari daftar');

        $this->actingAs($cashier)->get("/manage/members/{$member->id}")
            ->assertOk()
            ->assertSee('Nama Lama')
            ->assertSee('Ubah member')
            ->assertDontSee('Tugaskan')
            ->assertDontSee('Akhiri penugasan');

        $this->actingAs($cashier)->get("/manage/members/{$member->id}/edit")
            ->assertOk()
            ->assertDontSee('name="username"', false)
            ->assertDontSee('name="password"', false)
            ->assertDontSee('Tanggal lahir')
            ->assertDontSee('name="birth_date"', false)
            ->assertSee('hanya dapat diubah oleh owner');

        $this->actingAs($cashier)->put("/manage/members/{$member->id}", [
            'name' => 'Nama Baru',
            'phone' => '081200000009',
            'joined_at' => today()->toDateString(),
            'birth_date' => today()->subYears(20)->toDateString(),
            'username' => 'tidak.boleh',
            'password' => 'tidakBoleh123',
        ])->assertRedirect("/manage/members/{$member->id}");

        $this->assertSame('Nama Baru', $member->fresh()->name);
        $this->assertSame('nama.lama', $memberUser->fresh()->username);
        $this->assertTrue(Hash::check('password', $memberUser->fresh()->password));
        $this->assertSame('Nama Baru', $memberUser->fresh()->name);

        $this->actingAs($cashier)->delete("/manage/members/{$member->id}", ['reason' => 'tes'])
            ->assertForbidden();

        $this->assertNull($member->fresh()->deleted_at);
    }

    public function test_only_owner_can_update_member_username_and_password(): void
    {
        $owner = $this->owner();
        $cashier = User::factory()->cashier()->create();
        $memberUser = User::factory()->create([
            'name' => 'Member Lama',
            'username' => 'lama',
            'email' => 'lama@example.test',
            'password' => 'password',
            'role' => Role::MEMBER,
        ]);
        $member = Member::factory()->create([
            'name' => 'Member Lama',
            'phone' => '081200000011',
            'user_id' => $memberUser->id,
        ]);

        $this->actingAs($owner)->get("/manage/members/{$member->id}/edit")
            ->assertOk()
            ->assertSee('Username login member')
            ->assertSee('Password login member')
            ->assertDontSee('Tanggal lahir');

        $this->actingAs($cashier)->put("/manage/members/{$member->id}", [
            'name' => 'Member Diubah Kasir',
            'phone' => '081200000011',
            'joined_at' => today()->toDateString(),
            'username' => 'kasir.coba',
            'password' => 'kasirCoba123',
        ])->assertRedirect("/manage/members/{$member->id}");

        $memberUser->refresh();
        $this->assertSame('lama', $memberUser->username);
        $this->assertTrue(Hash::check('password', $memberUser->password));
        $this->assertSame('Member Diubah Kasir', $memberUser->name);

        $otherUser = User::factory()->create([
            'username' => 'dipakai',
            'role' => Role::MEMBER,
        ]);

        $this->actingAs($owner)->put("/manage/members/{$member->id}", [
            'name' => 'Member Baru',
            'phone' => '081200000012',
            'joined_at' => today()->toDateString(),
            'username' => 'DIPAKAI',
        ])->assertSessionHasErrors(['username' => 'Username sudah digunakan.']);

        $this->assertSame('lama', $memberUser->fresh()->username);

        $this->actingAs($owner)->put("/manage/members/{$member->id}", [
            'name' => 'Member Baru',
            'phone' => '081200000012',
            'joined_at' => today()->toDateString(),
            'username' => 'owner.ubah',
            'password' => 'passwordBaru456',
        ])->assertRedirect("/manage/members/{$member->id}");

        $memberUser->refresh();
        $this->assertSame('owner.ubah', $memberUser->username);
        $this->assertSame('Member Baru', $memberUser->name);
        $this->assertTrue(Hash::check('passwordBaru456', $memberUser->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'member.account_updated']);
        $this->assertSame('dipakai', $otherUser->username);
    }

    public function test_member_account_can_be_created_from_member_edit(): void
    {
        $owner = $this->owner();
        $member = Member::factory()->create([
            'name' => 'Tanpa Akun',
            'phone' => '081200000021',
        ]);

        $this->actingAs($owner)->put("/manage/members/{$member->id}", [
            'name' => 'Tanpa Akun',
            'phone' => '081200000021',
            'joined_at' => today()->toDateString(),
        ])->assertSessionHasErrors(['username', 'password']);

        $this->assertNull($member->fresh()->user_id);

        $this->actingAs($owner)->put("/manage/members/{$member->id}", [
            'name' => 'Tanpa Akun',
            'phone' => '081200000021',
            'joined_at' => today()->toDateString(),
            'username' => 'Akun.Baru',
            'password' => 'akunBaru123',
        ])->assertRedirect("/manage/members/{$member->id}");

        $member->refresh();
        $user = $member->user;
        $this->assertNotNull($user);
        $this->assertSame('akun.baru', $user->username);
        $this->assertSame(Role::MEMBER, $user->role);
        $this->assertTrue(Hash::check('akunBaru123', $user->password));
        $this->assertStringEndsWith('@members.oxygym.local', $user->email);
        $this->assertDatabaseHas('activity_logs', ['action' => 'member.account_created']);

        $this->actingAs($owner)->put("/manage/members/{$member->id}", [
            'name' => 'Tanpa Akun',
            'phone' => '081200000021',
            'joined_at' => today()->toDateString(),
            'username' => 'akun.baru',
            'password' => 'short',
        ])->assertSessionHasErrors('password');
    }

    public function test_member_birth_date_field_is_removed(): void
    {
        $owner = $this->owner();
        $member = Member::factory()->create(['birth_date' => '2000-01-01']);

        $this->actingAs($owner)->get("/manage/members/{$member->id}/edit")
            ->assertOk()
            ->assertDontSee('Tanggal lahir')
            ->assertDontSee('name="birth_date"', false);

        $this->actingAs($owner)->get("/manage/members/{$member->id}")
            ->assertOk()
            ->assertDontSee('Lahir 1 Jan 2000');
    }

    public function test_only_owner_and_cashier_can_access_member_management(): void
    {
        $member = Member::factory()->create();

        foreach ([
            User::factory()->trainer()->create(),
            User::factory()->member()->create(),
        ] as $actor) {
            $this->actingAs($actor)->get('/manage/members')->assertForbidden();
            $this->actingAs($actor)->get("/manage/members/{$member->id}")->assertForbidden();
            $this->actingAs($actor)->put("/manage/members/{$member->id}", [
                'name' => 'Tidak Boleh',
                'phone' => '081200000099',
                'joined_at' => today()->toDateString(),
            ])->assertForbidden();
        }
    }

    private function owner(): User
    {
        return User::factory()->create([
            'role' => Role::OWNER,
            'must_change_password' => false,
        ]);
    }
}
