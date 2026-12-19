<?php

declare(strict_types=1);

return [
    'alert_email' => env('BACKUP_ALERT_EMAIL'),
    'key_file' => env('BACKUP_KEY_FILE'),
    'public_root' => env('NEXVARY_PUBLIC_ROOT'),
    'keep' => (int) env('BACKUP_KEEP', 2),
    'history' => (int) env('BACKUP_HISTORY', 0),
    'daily' => (bool) env('BACKUP_DAILY', false),
    'thresholds' => [70, 80, 90, 95],
    'abilities' => ['view', 'create', 'verify', 'pin', 'download', 'restore', 'cleanup', 'settings'],
    'account' => [
        'used' => env('BACKUP_ACCOUNT_INODES'),
        'disk_bytes' => env('BACKUP_ACCOUNT_BYTES'),
        'account' => (int) env('BACKUP_ACCOUNT_LIMIT', 300000),
        'disk_limit' => env('BACKUP_DISK_QUOTA_BYTES'),
        'warning' => 150000, 'auto' => 170000, 'critical' => 185000, 'limit' => 200000,
    ],
    'uapi' => env('BACKUP_CPANEL_UAPI'),
];
