<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class StorageMonitor
{
    public function report(): array
    {
        return [
            'tables' => $this->tables(),
            'folders' => [
                'app' => $this->folderSize(storage_path('app')),
                'logs' => $this->folderSize(storage_path('logs')),
                'archives' => $this->folderSize(storage_path('app/private/archives')),
                'backups' => $this->folderSize(storage_path('app/private/backups')),
            ],
            'thresholds' => config('monitoring.thresholds'),
        ];
    }

    public function hostingUsage(?int $quotaMb = null): array
    {
        $quotaMb ??= (int) config('monitoring.hosting_quota_mb', 2048);
        $quotaMb = max(0, $quotaMb);
        $quotaBytes = $quotaMb * 1024 * 1024;
        $databaseBytes = array_sum(array_map(fn (array $table) => (int) $table['bytes'], $this->tables()));
        $storageBytes = $this->folderSize(storage_path());
        $usedBytes = $databaseBytes + $storageBytes;

        return [
            'quota_mb' => $quotaMb,
            'quota_bytes' => $quotaBytes,
            'used_bytes' => $usedBytes,
            'database_bytes' => $databaseBytes,
            'storage_bytes' => $storageBytes,
            'free_bytes' => max(0, $quotaBytes - $usedBytes),
            'percent' => $quotaBytes > 0 ? min(100, round(($usedBytes / $quotaBytes) * 100, 1)) : 0,
        ];
    }

    public function tables(): array
    {
        try {
            $database = DB::getDatabaseName();

            return DB::table('information_schema.tables')
                ->where('table_schema', $database)
                ->selectRaw('table_name as name, data_length + index_length as bytes, table_rows as rows_count')
                ->orderByDesc('bytes')
                ->get()
                ->map(fn ($table) => [
                    'name' => $table->name,
                    'bytes' => (int) $table->bytes,
                    'rows' => (int) $table->rows_count,
                ])
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    public function folderSize(string $path): int
    {
        if (! File::isDirectory($path)) {
            return 0;
        }

        $size = 0;

        foreach (File::allFiles($path) as $file) {
            $size += $file->getSize();
        }

        return $size;
    }

    public function human(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $index = 0;

        while ($bytes >= 1024 && $index < count($units) - 1) {
            $bytes /= 1024;
            $index++;
        }

        return number_format($bytes, $index === 0 ? 0 : 1, ',', '.').' '.$units[$index];
    }

    public function overThreshold(string $folder, int $bytes): bool
    {
        $thresholds = config('monitoring.thresholds');
        $key = $folder.'_mb';

        return isset($thresholds[$key]) && $bytes >= $thresholds[$key] * 1024 * 1024;
    }
}
