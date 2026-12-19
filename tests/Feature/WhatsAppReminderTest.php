<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Membership;
use App\Models\Package;
use App\Models\User;
use App\Services\WhatsAppReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_update_reminder_template_and_wa_button_uses_draft_for_expiring_member(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $cashier = User::factory()->cashier()->create();
        $member = Member::factory()->create([
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
        ]);
        $package = Package::factory()->duration(30)->create(['name' => 'Bulanan']);
        Membership::factory()->state([
            'member_id' => $member->id,
            'package_id' => $package->id,
            'start_date' => today()->subDays(27),
            'end_date' => today()->addDays(3),
        ])->create();

        $this->actingAs($owner)->get("/manage/members/{$member->id}")
            ->assertOk()
            ->assertSee('Draft WhatsApp Pengingat')
            ->assertSee('Template pesan WhatsApp')
            ->assertSee('{nama}')
            ->assertSee('{sisa_hari}');

        $this->actingAs($cashier)->get("/manage/members/{$member->id}")
            ->assertOk()
            ->assertDontSee('Draft WhatsApp Pengingat');

        $template = 'Halo {nama}, paket {paket} sisa {sisa_hari} hari sampai {tanggal_habis}.';
        $this->actingAs($owner)->put('/manage/reminder-template', [
            'whatsapp_reminder_template' => $template,
        ])->assertRedirect();

        $this->assertDatabaseHas('settings', [
            'name' => WhatsAppReminderService::SETTING_NAME,
            'value' => $template,
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'member.whatsapp_template_updated']);

        $this->actingAs($cashier)->put('/manage/reminder-template', [
            'whatsapp_reminder_template' => 'Tidak boleh.',
        ])->assertForbidden();

        $this->actingAs($owner)->put('/manage/reminder-template', [
            'whatsapp_reminder_template' => '',
        ])->assertSessionHasErrors('whatsapp_reminder_template');

        $expectedMessage = 'Halo Budi Santoso, paket Bulanan sisa 3 hari sampai '.tanggal_indonesia(today()->addDays(3)).'.';
        $expectedUrl = whatsapp_url($member->phone, $expectedMessage);

        $this->actingAs($owner)->get("/manage/members/{$member->id}")
            ->assertOk()
            ->assertSee($expectedUrl, false)
            ->assertSee('Draft pesan pengingat sisa hari paket sudah terisi otomatis.');
    }

    public function test_wa_button_has_no_reminder_draft_when_membership_is_still_long_or_phone_missing(): void
    {
        $owner = User::factory()->owner()->create(['must_change_password' => false]);
        $member = Member::factory()->create([
            'name' => 'Member Aktif',
            'phone' => '081298765432',
        ]);
        Membership::factory()->state([
            'member_id' => $member->id,
            'start_date' => today()->subDays(5),
            'end_date' => today()->addDays(20),
        ])->create();

        $this->actingAs($owner)->get("/manage/members/{$member->id}")
            ->assertOk()
            ->assertSee('https://wa.me/6281298765432"', false)
            ->assertDontSee('wa.me/6281298765432?text=', false)
            ->assertDontSee('Draft pesan pengingat sisa hari paket sudah terisi otomatis.');

        $withoutPhone = Member::factory()->create(['name' => 'Tanpa HP', 'phone' => null]);

        $this->actingAs($owner)->get("/manage/members/{$withoutPhone->id}")
            ->assertOk()
            ->assertSee('HP:')
            ->assertSee('Tanpa HP')
            ->assertDontSee('btn--wa', false);
    }
}
