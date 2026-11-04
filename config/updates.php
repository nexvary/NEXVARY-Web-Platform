<?php

declare(strict_types=1);

return [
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
