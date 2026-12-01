<?php

declare(strict_types=1);
use Illuminate\Console\Events\ScheduledTaskFailed;
use Symfony\Component\Console\Input\ArrayInput;

umask(0007);
$root = rtrim((string) getenv('MAIL_DEPLOY_ROOT'), '/');
if ($root === '' || $root[0] !== '/') {
    exit(1);
}

$storage = $root.'/shared/storage/framework';
$instance = fopen($storage.'/scheduler.lock', 'c');
if (! $instance) {
    exit(1);
}
if (! flock($instance, LOCK_EX | LOCK_NB)) {
    exit(0);
}

$lock = fopen($root.'/control/runtime.lock', 'rb');
if (! $lock) {
    exit(1);
}
if (! flock($lock, LOCK_SH | LOCK_NB) || is_file($root.'/control/transaction.json')) {
    exit(0);
}
$release = realpath($root.'/current');
if ($release === false || ! preg_match('~^'.preg_quote($root, '~').'/releases/[a-f0-9]{32}$~D', $release)) {
    exit(1);
}

if (! chdir($release)) {
    exit(1);
}

define('LARAVEL_START', microtime(true));
require $release.'/vendor/autoload.php';
$app = require $release.'/bootstrap/app.php';
$failed = false;
$app->make('events')->listen(ScheduledTaskFailed::class, static function () use (&$failed): void {
    $failed = true;
});
$status = $app->handleCommand(new ArrayInput([
    'command' => 'schedule:run',
    '--no-interaction' => true,
]));
if ($status !== 0 || $failed) {
    exit(1);
}

$temporary = tempnam($storage, 'scheduler-');
if ($temporary === false) {
    exit(1);
}
if (file_put_contents($temporary, gmdate(DATE_ATOM)."\n") === false
    || ! chmod($temporary, 0660) || ! rename($temporary, $storage.'/scheduler-heartbeat')) {
    unlink($temporary);
    exit(1);
}
