<?php

return [
    'edition' => env('NEXVARY_EDITION', 'website'),
    'mail_database' => env('NEXVARY_MAIL_DATABASE'),
    'admin_prefix' => env('NEXVARY_ADMIN_PREFIX', 'secure-control'),
    'csp_report_only' => (bool) env('NEXVARY_CSP_REPORT_ONLY', false),
    'languages' => env('NEXVARY_EDITION') === 'mail-center' ? ['en', 'ar'] : ['en', 'ar', 'tr', 'ru', 'de', 'it', 'es'],
    'social' => [
        'website' => 'https://nexvary.com/',
        'facebook' => 'https://www.facebook.com/share/14p9krEn5ij/',
        'email' => 'info@nexvary.com',
        'youtube' => 'https://www.youtube.com/@NexvaryInc',
        'x' => 'https://x.com/Nexvary',
    ],
];
