<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class BackupService
{
    public function run(): string
    {
        Storage::disk('local')->makeDirectory('backups');

        $filename = 'oxygym-'.now()->format('Ymd-His').'.sql';
        $path = Storage::disk('local')->path('backups/'.$filename);

        $binary = config('backup.mysqldump', 'mysqldump');
        $command = [
            $binary,
            '--host='.config('database.connections.mysql.host'),
            '--port='.config('database.connections.mysql.port'),
            '--user='.config('database.connections.mysql.username'),
            '--single-transaction',
            '--skip-comments',
            '--routines',
            '--result-file='.$path,
            config('database.connections.mysql.database'),
        ];

        $environment = [];
        if (config('database.connections.mysql.password')) {
            $environment['MYSQL_PWD'] = config('database.connections.mysql.password');
        }

        $process = new Process($command, null, $environment ?: null);
        $process->setTimeout(600);
        $process->run();

        if (! $process->isSuccessful() || ! File::exists($path) || File::size($path) === 0) {
            throw new \RuntimeException('Backup database gagal: '.trim($process->getErrorOutput()));
        }

        $this->pruneOldBackups(4);

        (new ActivityLogger)->log('activity', 'backup.created', null, null, [
            'file' => $filename,
            'bytes' => File::size($path),
        ]);

        return $filename;
    }

    public function pruneOldBackups(int $keep = 4): void
    {
        $files = collect(Storage::disk('local')->files('backups'))
            ->filter(fn ($file) => str_ends_with($file, '.sql'))
            ->sortDesc()
            ->values();

        $files->slice($keep)->each(fn ($file) => Storage::disk('local')->delete($file));
    }

    public function backups(): array
    {
        return collect(Storage::disk('local')->files('backups'))
            ->filter(fn ($file) => str_ends_with($file, '.sql'))
            ->sortDesc()
            ->map(fn ($file) => [
                'name' => basename($file),
                'size' => Storage::disk('local')->size($file),
                'modified' => Storage::disk('local')->lastModified($file),
            ])
            ->values()
            ->all();
    }
}
