<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Models\Member;
use App\Models\Membership;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberTierTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_tier_is_computed_from_duration_and_expiry(): void
    {
        $silver = Member::factory()->create();
        Membership::factory()->state(['member_id' => $silver->id])->create();

        $gold = Member::factory()->create();
        Membership::factory()->state([
            'member_id' => $gold->id,
            'package_id' => Package::factory()->duration(90)->create()->id,
            'start_date' => today()->subDays(5),
            'end_date' => today()->addDays(85),
        ])->create();

        $accumulatedGold = Member::factory()->create();
        foreach ([40, 40, 10] as $daysAgo) {
            Membership::factory()->state([
                'member_id' => $accumulatedGold->id,
                'package_id' => Package::factory()->duration(30)->create()->id,
                'start_date' => today()->subDays($daysAgo),
                'end_date' => today()->subDays($daysAgo)->addDays(29),
            ])->create();
        }
        Membership::factory()->state([
            'member_id' => $accumulatedGold->id,
            'package_id' => Package::factory()->duration(30)->create()->id,
            'start_date' => today(),
            'end_date' => today()->addDays(29),
        ])->create();

        $platinum = Member::factory()->create();
        Membership::factory()->state([
            'member_id' => $platinum->id,
            'package_id' => Package::factory()->duration(365)->create()->id,
            'start_date' => today()->subDays(10),
            'end_date' => today()->addDays(354),
        ])->create();

        $expired = Member::factory()->create();
        Membership::factory()->state([
            'member_id' => $expired->id,
            'package_id' => Package::factory()->duration(365)->create()->id,
            'start_date' => today()->subDays(400),
            'end_date' => today()->subDays(36),
            'status' => MembershipStatus::ACTIVE,
        ])->create();

        $this->assertSame('silver', $silver->tier());
        $this->assertSame('MEMBER SILVER', $silver->tierLabel());
        $this->assertSame('gold', $gold->tier());
        $this->assertSame('MEMBER GOLD', $gold->tierLabel());
        $this->assertSame('gold', $accumulatedGold->tier());
        $this->assertSame('platinum', $platinum->tier());
        $this->assertSame('MEMBER PLATINUM', $platinum->tierLabel());
        $this->assertSame('expired', $expired->tier());
        $this->assertSame('SUDAH KEDALUWARSA', $expired->tierLabel());

        $notMember = Member::factory()->create();
        $this->assertSame('not_member', $notMember->tier());
        $this->assertSame('BELUM MEMBER', $notMember->tierLabel());
    }

    public function test_member_portal_card_uses_tier_class_and_label(): void
    {
        $user = User::factory()->member()->create();
        $member = Member::factory()->create(['user_id' => $user->id]);
        Membership::factory()->state([
            'member_id' => $member->id,
            'package_id' => Package::factory()->duration(90)->create()->id,
            'start_date' => today()->subDays(5),
            'end_date' => today()->addDays(85),
        ])->create();

        $this->actingAs($user)->get('/member/dashboard')
            ->assertOk()
            ->assertSee('Selamat datang')
            ->assertSee($member->name)
            ->assertSee('member-card--gold', false)
            ->assertSee('MEMBER GOLD');

        $expiredUser = User::factory()->member()->create();
        $expiredMember = Member::factory()->create(['user_id' => $expiredUser->id]);
        Membership::factory()->state(['member_id' => $expiredMember->id])->expired()->create();

        $this->actingAs($expiredUser)->get('/member/dashboard')
            ->assertOk()
            ->assertSee('member-card--expired', false)
            ->assertSee('SUDAH KEDALUWARSA')
            ->assertSee('Keanggotaan sudah kedaluwarsa')
            ->assertDontSee('Check-in Sekarang');
    }

    public function test_active_member_portal_shows_check_in_button(): void
    {
        $user = User::factory()->member()->create();
        $member = Member::factory()->create(['user_id' => $user->id]);
        Membership::factory()->state(['member_id' => $member->id])->create();

        $this->actingAs($user)->get('/member/dashboard')
            ->assertOk()
            ->assertSee('Check-in Sekarang');
    }
}
