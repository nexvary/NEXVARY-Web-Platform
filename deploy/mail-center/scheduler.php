<?php

declare(strict_types=1);

umask(0007);
$root = rtrim((string) getenv('MAIL_DEPLOY_ROOT'), '/');
if ($root === '' || $root[0] !== '/') {
    exit(1);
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

$scheduler = proc_open([PHP_BINARY, $release.'/artisan', 'schedule:run', '--no-interaction'], [STDIN, STDOUT, STDERR], $pipes, $release);
if (! is_resource($scheduler) || proc_close($scheduler) !== 0) {
    exit(1);
}

$storage = $root.'/shared/storage/framework';
$temporary = tempnam($storage, 'scheduler-');
if ($temporary === false || file_put_contents($temporary, gmdate(DATE_ATOM)."\n") === false
    || ! chmod($temporary, 0660) || ! rename($temporary, $storage.'/scheduler-heartbeat')) {
    exit(1);
}
