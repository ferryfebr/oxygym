<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class HelperTest extends TestCase
{
    public function test_rupiah_formats_integer_rupiah(): void
    {
        $this->assertSame('Rp 1.250.000', rupiah(1250000));
        $this->assertSame('Rp 0', rupiah(0));
        $this->assertSame('Rp 30.000', rupiah('30000'));
    }

    public function test_tanggal_indonesia_formats_date_in_indonesian(): void
    {
        $this->assertSame('12 Des 2026', tanggal_indonesia('2026-12-12'));
        $this->assertSame('1 Jan 2027', tanggal_indonesia('2027-01-01'));
    }

    public function test_whatsapp_url_normalizes_indonesian_phone_numbers(): void
    {
        $this->assertSame('https://wa.me/628123456789', whatsapp_url('0812-3456-789'));
        $this->assertSame('https://wa.me/628123456789', whatsapp_url('8123456789'));
        $this->assertSame('https://wa.me/628123456789', whatsapp_url('+62 812 3456 789'));
        $this->assertSame('https://wa.me/628123456789?text=Halo%20Budi', whatsapp_url('0812-3456-789', 'Halo Budi'));
        $this->assertSame('https://wa.me/628123456789', whatsapp_url('0812-3456-789', '   '));
        $this->assertNull(whatsapp_url(null, 'Halo'));
    }
}
