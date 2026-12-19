<?php

namespace Tests\Feature;

use App\Enums\PtSessionStatus;
use App\Models\Member;
use App\Models\Membership;
use App\Models\PtSession;
use App\Models\Trainer;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OwnerMemberActivityTest extends TestCase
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

    public function test_owner_member_list_marks_members_currently_training_today(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $training = Member::factory()->create(['name' => 'Sedang Latihan']);
        $idle = Member::factory()->create(['name' => 'Belum Latihan']);
        $cashier = User::factory()->cashier()->create();

        Visit::factory()->create([
            'member_id' => $training->id,
            'cashier_id' => $cashier->id,
            'checked_in_at' => today()->setTime(9, 0),
            'checked_out_at' => null,
        ]);
        Visit::factory()->create([
            'member_id' => $idle->id,
            'cashier_id' => $cashier->id,
            'checked_in_at' => today()->setTime(7, 0),
            'checked_out_at' => today()->setTime(8, 0),
        ]);

        $response = $this->actingAs($owner)->get('/manage/members');

        $response->assertOk()
            ->assertSee('Sedang latihan hari ini: 1')
            ->assertSee('SEDANG LATIHAN')
            ->assertSee('training-dot', false)
            ->assertSeeInOrder(['Sedang Latihan', 'Belum Latihan'])
            ->assertSee('Detail');

        $this->assertSame(1, substr_count($response->getContent(), 'class="training-dot"'));

        $this->actingAs($owner)->get("/manage/members/{$training->id}")
            ->assertOk()
            ->assertSee('SEDANG LATIHAN')
            ->assertSee('Check-in pukul 09:00');
    }

    public function test_owner_member_list_orders_training_then_newest_members(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create();

        $older = Member::factory()->create(['name' => 'Member Lama']);
        $older->forceFill(['created_at' => now()->subDays(3)])->save();

        $newest = Member::factory()->create(['name' => 'Member Baru Ditambahkan']);

        $training = Member::factory()->create(['name' => 'Sedang Latihan']);
        $training->forceFill(['created_at' => now()->subDays(5)])->save();

        Visit::factory()->create([
            'member_id' => $training->id,
            'cashier_id' => $cashier->id,
            'checked_in_at' => today()->setTime(9, 0),
            'checked_out_at' => null,
        ]);

        $this->actingAs($owner)->get('/manage/members')
            ->assertOk()
            ->assertSeeInOrder(['Sedang Latihan', 'Member Baru Ditambahkan', 'Member Lama']);
    }

    public function test_owner_member_detail_shows_monthly_training_accumulation(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $member = Member::factory()->create(['name' => 'Member Akumulasi']);
        $cashier = User::factory()->cashier()->create();
        $trainerUser = User::factory()->trainer()->create();
        $trainer = Trainer::factory()->state(['user_id' => $trainerUser->id])->create();
        Membership::factory()->state(['member_id' => $member->id])->create();

        Visit::factory()->create([
            'member_id' => $member->id,
            'cashier_id' => $cashier->id,
            'checked_in_at' => today()->setTime(9, 0),
            'checked_out_at' => today()->setTime(10, 0),
        ]);
        Visit::factory()->create([
            'member_id' => $member->id,
            'cashier_id' => $cashier->id,
            'checked_in_at' => today()->subMonth()->startOfMonth()->setTime(9, 0),
            'checked_out_at' => today()->subMonth()->startOfMonth()->setTime(10, 0),
        ]);
        PtSession::factory()->state([
            'trainer_id' => $trainer->id,
            'member_id' => $member->id,
            'starts_at' => today()->setTime(11, 0),
            'ends_at' => today()->setTime(12, 0),
            'status' => PtSessionStatus::DONE,
        ])->create();

        $this->actingAs($owner)->get("/manage/members/{$member->id}")
            ->assertOk()
            ->assertSee('Akumulasi latihan per bulan')
            ->assertSee('Kunjungan Gym')
            ->assertSee('Sesi PT')
            ->assertSee('Ubah member')
            ->assertDontSee('Data tubuh terbaru')
            ->assertDontSee('Program latihan');
    }
}
