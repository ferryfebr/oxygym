<?php

use Carbon\Carbon;

function rupiah(int|float|string|null $amount): string
{
    $value = (int) round((float) ($amount ?? 0));
    $formatted = number_format(abs($value), 0, ',', '.');

    return ($value < 0 ? '-Rp ' : 'Rp ').$formatted;
}

function tanggal_indonesia(DateTimeInterface|string|null $date, string $format = 'j M Y'): string
{
    if ($date === null) {
        return '-';
    }

    $carbon = $date instanceof DateTimeInterface
        ? Carbon::instance($date)
        : Carbon::parse($date);

    return $carbon->locale('id')->translatedFormat($format);
}

function whatsapp_url(?string $phone, ?string $message = null): ?string
{
    if (! $phone) {
        return null;
    }

    $digits = preg_replace('/\D+/', '', $phone);

    if (! $digits) {
        return null;
    }

    if (str_starts_with($digits, '0')) {
        $digits = '62'.substr($digits, 1);
    } elseif (str_starts_with($digits, '8')) {
        $digits = '62'.$digits;
    }

    $url = 'https://wa.me/'.$digits;

    if ($message !== null && trim($message) !== '') {
        $url .= '?text='.rawurlencode($message);
    }

    return $url;
}
