<?php

declare(strict_types=1);

if (config('nexvary.personal')) {
    require __DIR__.'/personal.php';

    return;
}

foreach (['web', 'app-public', 'our-work', 'contact', 'app-center', 'public-seo', 'security-command', 'deployments'] as $file) {
    require __DIR__.'/'.$file.'.php';
}
