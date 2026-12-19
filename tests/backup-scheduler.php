<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Carbon;

require __DIR__.'/../vendor/autoload.php';
$root = $argv[1] ?? '';
if (getenv('APP_ENV') !== 'testing' || realpath($root) !== $root || scandir($root) !== ['.', '..']
    || ini_get('zend.assertions') !== '1' || ! function_exists('pcntl_fork')) {
    throw new RuntimeException('Require pcntl, testing, assertions and new private directory');
}
putenv('BACKUP_KEY_FILE='.$root.'/key');
putenv('CACHE_STORE=file');
$_SERVER['CACHE_STORE'] = $_ENV['CACHE_STORE'] = 'file';
$_SERVER['BACKUP_KEY_FILE'] = $_ENV['BACKUP_KEY_FILE'] = $root.'/key';
$app = require __DIR__.'/../bootstrap/app.php';
$app->useStoragePath($root);
$app->make(Kernel::class)->bootstrap();
assert(! $app->configurationIsCached() && config('cache.default') === 'file');
assert(str_starts_with(config('cache.stores.file.path'), $root.'/'));
$tick = collect(app(Schedule::class)->events())->sole(fn ($event) => str_contains((string) $event->command, 'nexvary:backup tick'));
assert($tick->withoutOverlapping && $tick->expiresAt === 120);
$mutex = $tick->mutex;
Carbon::setTestNow('2036-01-01 00:00:00 UTC');
$pid = pcntl_fork();
if ($pid === 0) {
    assert($mutex->create($tick));
    $file = fopen($root.'/operations.lock', 'c');
    assert(flock($file, LOCK_EX | LOCK_NB));
    posix_kill(getmypid(), SIGKILL);
    exit(2);
}
assert($pid > 0 && pcntl_waitpid($pid, $status) === $pid);
assert(pcntl_wifsignaled($status) && pcntl_wtermsig($status) === SIGKILL);
$file = fopen($root.'/operations.lock', 'c');
assert(flock($file, LOCK_EX | LOCK_NB));
fclose($file);
Carbon::setTestNow('2036-01-01 01:59:59 UTC');
assert(! $mutex->create($tick));
Carbon::setTestNow('2036-01-01 02:00:01 UTC');
assert($mutex->create($tick));
$mutex->forget($tick);
echo "SIGKILL released flock, Laravel tick mutex expired after 120 virtual minutes\n";
