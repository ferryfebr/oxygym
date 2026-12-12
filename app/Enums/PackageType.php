<?php

namespace App\Enums;

enum PackageType: string
{
    case DURATION = 'duration';
    case VISIT_PACK = 'visit_pack';
    case SINGLE_VISIT = 'single_visit';
    case PT_SESSION = 'pt_session';

    public function label(): string
    {
        return match ($this) {
            self::DURATION => 'Paket Durasi',
            self::VISIT_PACK => 'Paket Kuota Kunjungan',
            self::SINGLE_VISIT => 'Kunjungan Harian',
            self::PT_SESSION => 'Paket Sesi PT',
        };
    }

    public function requiresMember(): bool
    {
        return $this !== self::SINGLE_VISIT;
    }

    public function requiresDurationDays(): bool
    {
        return $this === self::DURATION;
    }

    public function requiresVisitQuota(): bool
    {
        return in_array($this, [self::VISIT_PACK, self::PT_SESSION], true);
    }
}
