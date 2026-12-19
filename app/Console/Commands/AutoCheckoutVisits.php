<?php

namespace App\Console\Commands;

use App\Models\Visit;
use Illuminate\Console\Command;

class AutoCheckoutVisits extends Command
{
    protected $signature = 'visits:auto-checkout';

    protected $description = 'Checkout otomatis kunjungan yang masih terbuka pada pukul 23:00 waktu setempat';

    public function handle(): int
    {
        $now = now();
        $closed = 0;

        Visit::query()
            ->whereNull('checked_out_at')
            ->where('checked_in_at', '<', today()->addDay())
            ->orderBy('id')
            ->chunkById(500, function ($visits) use ($now, &$closed) {
                foreach ($visits as $visit) {
                    $checkoutAt = $visit->checked_in_at->copy()->startOfDay()->setTime(23, 0);

                    if ($checkoutAt->lte($now)) {
                        $visit->update(['checked_out_at' => $checkoutAt]);
                        $closed++;
                    }
                }
            });

        $this->info("Auto checkout selesai: {$closed} kunjungan ditutup.");

        return self::SUCCESS;
    }
}
