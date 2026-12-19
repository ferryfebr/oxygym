<?php

namespace App\Services;

use App\Models\Member;
use App\Models\Setting;
use App\Models\User;

class WhatsAppReminderService
{
    public const SETTING_NAME = 'whatsapp_reminder_template';

    public const DEFAULT_TEMPLATE = 'Halo {nama}, sisa paket {paket} Anda tinggal {sisa_hari} hari (berakhir {tanggal_habis}). Yuk perpanjang di kasir OXYGYM agar tetap bisa latihan. Terima kasih!';

    public function template(): string
    {
        return Setting::getValue(self::SETTING_NAME, self::DEFAULT_TEMPLATE) ?? self::DEFAULT_TEMPLATE;
    }

    public function saveTemplate(string $template, User $actor): void
    {
        $old = $this->template();
        Setting::setValue(self::SETTING_NAME, $template);

        (new ActivityLogger)->log('activity', 'member.whatsapp_template_updated', null, [
            'template' => $old,
        ], [
            'template' => $template,
        ], $actor);
    }

    public function draftFor(Member $member): ?string
    {
        $membership = $member->activeMembership();

        if ($membership) {
            $daysLeft = max(0, (int) today()->diffInDays($membership->end_date));

            if ($daysLeft > 5) {
                return null;
            }
        } else {
            $membership = $member->memberships()->with('package')->latest('end_date')->first();

            if (! $membership) {
                return null;
            }

            $daysLeft = 0;
        }

        if (! $membership->package) {
            return null;
        }

        return str_replace(
            ['{nama}', '{sisa_hari}', '{tanggal_habis}', '{paket}'],
            [
                $member->name,
                (string) $daysLeft,
                tanggal_indonesia($membership->end_date),
                $membership->package->name,
            ],
            $this->template(),
        );
    }
}
