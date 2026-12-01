<?php

declare(strict_types=1);

return [
    'rich_templates' => env('NEXVARY_MAIL_RICH_TEMPLATES', true),
    'privacy_inspector' => env('NEXVARY_MAIL_PRIVACY_INSPECTOR', true),
    'confidential' => env('NEXVARY_MAIL_CONFIDENTIAL', false),
    'release_root' => env('NEXVARY_MAIL_RELEASE_ROOT'),
    'staging_recipients' => env('NEXVARY_MAIL_STAGING_RECIPIENTS', ''),

    'confidential_reader_hosts' => array_map('trim', explode(',', strtolower((string) env('NEXVARY_MAIL_CONFIDENTIAL_READER_HOSTS', '')))),
    'recipient_google' => [
        'client_id' => env('NEXVARY_MAIL_RECIPIENT_GOOGLE_CLIENT_ID'),
        'client_secret' => env('NEXVARY_MAIL_RECIPIENT_GOOGLE_CLIENT_SECRET'),
    ],

    'oauth' => [
        'google' => [
            'client_id' => env('NEXVARY_MAIL_GOOGLE_CLIENT_ID'),
            'client_secret' => env('NEXVARY_MAIL_GOOGLE_CLIENT_SECRET'),
        ],
        'microsoft' => [
            'client_id' => env('NEXVARY_MAIL_MICROSOFT_CLIENT_ID'),
            'client_secret' => env('NEXVARY_MAIL_MICROSOFT_CLIENT_SECRET'),
        ],
    ],
];
