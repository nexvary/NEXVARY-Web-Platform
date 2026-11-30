<?php

declare(strict_types=1);

use App\MailCenter\Release\MailReleaseChannel;
use App\MailCenter\Release\MailReleaseWorker;
use App\MailCenter\Release\ReleaseControl;

require __DIR__.'/vendor/autoload.php';

umask(0027);
$root = rtrim((string) getenv('MAIL_DEPLOY_ROOT'), '/');
$channel = (string) getenv('MAIL_CHANNEL');
$key = file_get_contents(__DIR__.'/channel-public.pem');
if ($root === '' || $root[0] !== '/' || $channel === '' || $key === false) {
    throw new RuntimeException('The worker requires a private deployment root, channel and pinned public key.');
}

$worker = new MailReleaseWorker(new ReleaseControl($root), new MailReleaseChannel($channel, $key), $root.'/shared/data/mail.sqlite');
if (($argv[1] ?? '') === 'bootstrap') {
    $worker->bootstrap();
    exit;
}

if (($argv[1] ?? '') === 'once') {
    $worker->tick();
    exit;
}

while (true) {
    try {
        $worker->tick();
    } catch (Throwable $failure) {
        error_log('Mail release worker: '.$failure->getMessage());
    }
    sleep(2);
}
