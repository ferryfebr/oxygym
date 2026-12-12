<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database';

    protected $description = 'Buat backup database dan simpan empat salinan terakhir';

    public function handle(BackupService $backups): int
    {
        try {
            $filename = $backups->run();
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Backup dibuat: '.$filename);

        return self::SUCCESS;
    }
}
