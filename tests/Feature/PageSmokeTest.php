<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\CashierShift;
use App\Models\Member;
use App\Models\MemberTrainer;
use App\Models\Package;
use App\Models\Product;
use App\Models\Promo;
use App\Models\PtSession;
use App\Models\Trainer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_pages_render(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create();
        $trainerUser = User::factory()->trainer()->create();
        $trainer = Trainer::factory()->state(['user_id' => $trainerUser->id])->create();
        $member = Member::factory()->create();
        MemberTrainer::create(['member_id' => $member->id, 'trainer_id' => $trainer->id, 'started_at' => today()]);
        $package = Package::factory()->create();
        $product = Product::factory()->create();
        $transaction = Transaction::factory()->create(['cashier_id' => $cashier->id]);
        $session = PtSession::factory()->state([
            'trainer_id' => $trainer->id,
            'member_id' => $member->id,
            'starts_at' => now()->addDay()->setTime(9, 0),
            'ends_at' => now()->addDay()->setTime(10, 0),
        ])->create();
        $promo = Promo::create([
            'title' => 'Promo',
            'body' => 'Isi',
            'start_date' => today(),
            'is_active' => true,
        ]);
        $announcement = Announcement::create([
            'title' => 'Info',
            'body' => 'Isi',
            'published_at' => now(),
            'is_active' => true,
            'created_by' => $owner->id,
        ]);

        $pages = [
            '/manage/dashboard',
            '/manage/activity-logs',
            '/manage/users',
            '/manage/users/create',
            "/manage/users/{$cashier->id}/edit",
            '/manage/members',
            '/manage/members/create',
            "/manage/members/{$member->id}",
            "/manage/members/{$member->id}/edit",
            '/manage/packages',
            '/manage/packages/create',
            "/manage/packages/{$package->id}/edit",
            '/manage/products',
            '/manage/products/create',
            "/manage/products/{$product->id}/edit",
            '/manage/transactions',
            "/manage/transactions/{$transaction->id}",
            '/manage/trainers',
            '/manage/trainers/create',
            "/manage/trainers/{$trainer->id}/edit",
            '/manage/promos',
            '/manage/promos/create',
            "/manage/promos/{$promo->id}/edit",
            '/manage/announcements',
            '/manage/announcements/create',
            "/manage/announcements/{$announcement->id}/edit",
            '/manage/pt-sessions',
            '/manage/reports',
            "/manage/pt-sessions?month={$session->starts_at->format('Y-m')}",
        ];

        foreach ($pages as $page) {
            $response = $this->actingAs($owner)->get($page);

            $this->assertSame(200, $response->status(), "Halaman {$page} gagal dengan status {$response->status()}.");
        }
    }

    public function test_role_dashboards_and_trainer_pages_render(): void
    {
        $trainerUser = User::factory()->trainer()->create();
        $trainer = Trainer::factory()->state(['user_id' => $trainerUser->id])->create();
        $member = Member::factory()->create();
        MemberTrainer::create(['member_id' => $member->id, 'trainer_id' => $trainer->id, 'started_at' => today()]);
        $memberUser = User::factory()->member()->create();
        $portalMember = Member::factory()->create(['user_id' => $memberUser->id]);

        $this->actingAs($trainerUser)->get('/trainer/dashboard')->assertOk()->assertSee('Portal PT');
        $this->actingAs($trainerUser)->get('/trainer/sessions')->assertOk();
        $this->actingAs($trainerUser)->get("/trainer/members/{$member->id}")->assertOk();
        $this->actingAs($memberUser)->get('/member/dashboard')->assertOk()->assertSee($portalMember->name);
    }

    public function test_cashier_pos_and_transaction_pages_render(): void
    {
        $cashier = User::factory()->cashier()->create();
        CashierShift::factory()->state(['cashier_id' => $cashier->id])->create();
        Package::factory()->create();
        Product::factory()->create();

        $this->actingAs($cashier)->get('/dashboard')->assertOk()->assertSee('Dasbor Kasir');
        $this->actingAs($cashier)->get('/pos')->assertOk()->assertSee('POS');
        $this->actingAs($cashier)->get('/pos/transactions')->assertOk();
        $this->actingAs($cashier)->get('/pos/shifts')->assertOk()->assertSee('Riwayat Shift Saya');
    }
}
