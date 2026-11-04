<?php

return [
    // Opt in per installation. Never enable this on the company site by default.
    'enabled' => (bool) env('WHITE_LABEL_ENABLED', false),
    'name' => env('WHITE_LABEL_NAME', 'Your Company'),
    'origin' => env('WHITE_LABEL_ORIGIN', env('APP_URL', 'http://localhost')),
    'logo' => '/assets/white-label/mark.svg',
];
