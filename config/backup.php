<?php

declare(strict_types=1);

return [
    'ephemeral_drill' => (bool) env('BACKUP_EPHEMERAL_DRILL', false),
    'drill_connection' => env('BACKUP_DRILL_CONNECTION'),
    'alert_email' => env('BACKUP_ALERT_EMAIL'),
    'key_file' => env('BACKUP_KEY_FILE'),
    'public_root' => env('NEXVARY_PUBLIC_ROOT'),
    'keep' => (int) env('BACKUP_KEEP', 2),
    'history' => (int) env('BACKUP_HISTORY', 0),
    'daily' => (bool) env('BACKUP_DAILY', false),
    'thresholds' => [70, 80, 90, 95],
    'abilities' => ['view', 'create', 'verify', 'pin', 'download', 'restore', 'cleanup', 'settings'],
    'max_bytes' => (int) env('BACKUP_GB', 25) * 1000000000,
    'account' => [
        'used' => env('BACKUP_ACCOUNT_INODES'),
        'disk_bytes' => env('BACKUP_ACCOUNT_BYTES'),
        'account' => (int) env('BACKUP_ACCOUNT_LIMIT', 300000),
        'disk_limit' => env('BACKUP_DISK_QUOTA_BYTES'),
        'warning' => (int) env('BACKUP_WARNING', 150000),
        'auto' => (int) env('BACKUP_AUTO', 170000),
        'critical' => (int) env('BACKUP_CRITICAL', 185000),
        'limit' => (int) env('BACKUP_LIMIT', 200000),
    ],
    'uapi' => env('BACKUP_CPANEL_UAPI'),
];
