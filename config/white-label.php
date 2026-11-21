<?php

return [
    // Opt in per installation. Never enable this on the company site by default.
    'enabled' => (bool) env('WHITE_LABEL_ENABLED', false),
    'name' => env('WHITE_LABEL_NAME', 'Your Company'),
    'origin' => env('WHITE_LABEL_ORIGIN', env('APP_URL', 'http://localhost')),
    // Configure the immediate reverse-proxy CIDRs after verifying your deployment topology.
    'trusted_country_proxies' => array_values(array_filter(explode(',', (string) env('WHITE_LABEL_COUNTRY_PROXIES', '')))),
    'google_client_id' => env('WHITE_LABEL_GOOGLE_CLIENT_ID'),
    'google_client_secret' => env('WHITE_LABEL_GOOGLE_CLIENT_SECRET'),
    'google_redirect_uri' => env('WHITE_LABEL_GOOGLE_REDIRECT_URI'),
    'release_public_key' => env('WHITE_LABEL_RELEASE_PUBLIC_KEY'),
    'public_root' => env('WHITE_LABEL_PUBLIC_ROOT', dirname(base_path()).'/public_html'),
    'logo' => '/assets/white-label/mark.svg',
    'license_public_key' => env('WHITE_LABEL_LICENSE_PUBLIC_KEY'),
    'siteos_manifest_url' => env('WHITE_LABEL_SITEOS_MANIFEST_URL'),
];
