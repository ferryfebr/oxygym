<?php

namespace App\Console\Commands;

use App\Services\RetentionService;
use Illuminate\Console\Command;

class RetentionPrune extends Command
{
    protected $signature = 'retention:prune {--category= : Batasi ke satu kategori}';

    protected $description = 'Pangkas log, kunjungan, dan arsipkan transaksi lama sesuai pengaturan retensi';

    public function handle(RetentionService $retention): int
    {
        $results = $retention->prune($this->option('category'));

        if ($results === []) {
            $this->info('Tidak ada pengaturan retensi aktif.');

            return self::SUCCESS;
        }

        foreach ($results as $category => $deleted) {
            $this->line("{$category}: {$deleted} baris");
        }

        return self::SUCCESS;
    }
}
