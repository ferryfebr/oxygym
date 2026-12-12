<?php

return [
    'thresholds' => [
        'app_mb' => (int) env('MONITOR_APP_MB', 1500),
        'logs_mb' => (int) env('MONITOR_LOGS_MB', 100),
        'archives_mb' => (int) env('MONITOR_ARCHIVES_MB', 500),
        'backups_mb' => (int) env('MONITOR_BACKUPS_MB', 500),
    ],
];
