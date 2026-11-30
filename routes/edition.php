<?php

declare(strict_types=1);

require __DIR__.'/web.php';

if (config('nexvary.edition') === 'website') {
    require __DIR__.'/app-public.php';
    require __DIR__.'/our-work.php';
    require __DIR__.'/contact.php';
    require __DIR__.'/app-center.php';
    require __DIR__.'/public-seo.php';
    require __DIR__.'/security-command.php';
    require __DIR__.'/deployments.php';
}

require __DIR__.'/mail-center.php';

if (config('nexvary.edition') === 'mail-center' && config('mail-center.confidential')) {
    require __DIR__.'/mail-center-confidential.php';
}
