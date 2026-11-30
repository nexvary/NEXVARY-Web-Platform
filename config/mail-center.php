<?php

declare(strict_types=1);

return [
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
