<?php

declare(strict_types=1);

return [
    'uapi' => env('BACKUP_CPANEL_UAPI'),
    'alert_email' => env('BACKUP_ALERT_EMAIL'),
    'abilities' => ['backup.view', 'backup.verify', 'backup.configure', 'backup.cleanup', 'backup.download', 'backup.restore'],
    'backups' => [
        'keep' => (int) env('BACKUP_KEEP', 2),
        'history' => (int) env('BACKUP_HISTORY', 0),
        'used' => env('BACKUP_ACCOUNT_INODES'),
        'disk_bytes' => env('BACKUP_ACCOUNT_BYTES'),
        'warning' => (int) env('BACKUP_WARNING', 150000),
        'auto' => (int) env('BACKUP_AUTO', 170000),
        'critical' => (int) env('BACKUP_CRITICAL', 185000),
        'limit' => (int) env('BACKUP_LIMIT', 200000),
        'account' => (int) env('BACKUP_ACCOUNT_LIMIT', 300000),
        'gb' => (int) env('BACKUP_GB', 25),
    ],
    'public_root' => env('NEXVARY_PUBLIC_ROOT'),
    'php_binary' => env('NEXVARY_UPDATE_PHP_BINARY'),
    'current_version' => env('NEXVARY_VERSION', '0.1.0-dev'),
    'channel' => env('NEXVARY_UPDATE_CHANNEL', 'stable'),
    'manifest_url' => env(
        'NEXVARY_UPDATE_MANIFEST_URL',
        'https://api.github.com/repos/nexvary/NEXVARY-Web-Platform/contents/update-manifest.json?ref=update-channel'
    ),
    'github_token' => env('NEXVARY_GITHUB_TOKEN'),
    'timeout' => (int) env('NEXVARY_UPDATE_TIMEOUT', 30),
    'download_timeout' => (int) env('NEXVARY_UPDATE_DOWNLOAD_TIMEOUT', 180),
    'max_archive_mb' => (int) env('NEXVARY_UPDATE_MAX_ARCHIVE_MB', 220),
];
