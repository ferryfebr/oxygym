<?php

namespace App\Console\Commands;

use App\Services\SummaryService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SummariesDaily extends Command
{
    protected $signature = 'summaries:daily {--date= : Tanggal YYYY-MM-DD, default kemarin}';

    protected $description = 'Buat atau perbarui ringkasan harian transaksi dan kunjungan';

    public function handle(SummaryService $summaries): int
    {
        $date = $this->option('date')
            ? Carbon::parse($this->option('date'))
            : today()->subDay();

        $summary = $summaries->generate($date);

        $this->info("Ringkasan {$summary->date->toDateString()}: omzet {$summary->total_revenue}, {$summary->transaction_count} transaksi, {$summary->visit_count} kunjungan.");

        return self::SUCCESS;
    }
}
