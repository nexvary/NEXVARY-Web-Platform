<?php

declare(strict_types=1);

use App\Support\FullBackup;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Carbon;
use Symfony\Component\Process\Process;

require __DIR__.'/../vendor/autoload.php';
$root = $argv[1] ?? '';
if (getenv('APP_ENV') !== 'testing' || realpath($root) !== $root || scandir($root) !== ['.', '..']
    || ini_get('zend.assertions') !== '1') {
    throw new RuntimeException('Require testing environment, assertions and a new private root');
}
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$site = config('nexvary.personal') ? 'me' : 'main';
$base = $root.'/application';
foreach (['vendor', 'public', 'storage/app/private', 'storage/logs', 'bootstrap/cache', 'database'] as $name) {
    mkdir($base.'/'.$name, 0700, true);
}
$app->setBasePath($base);
$app->useStoragePath($base.'/storage');
$app->usePublicPath($base.'/public');
file_put_contents($root.'/key', random_bytes(48));
chmod($root.'/key', 0600);
file_put_contents($base.'/.env', 'PRIVATE=fixture');
file_put_contents($base.'/artisan', 'fixture');
file_put_contents($base.'/vendor/autoload.php', 'fixture');
file_put_contents($base.'/public/index.php', 'fixture');
file_put_contents($base.'/storage/logs/private.log', 'excluded');
file_put_contents($base.'/storage/app/private/upload', 'صورة خاصة');
$db = $base.'/database/fixture.sqlite';
touch($db);
file_put_contents($base.'/database/other.sqlite', 'auxiliary');
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $db,
    'database.connections.sqlite.url' => null, 'backup.key_file' => $root.'/key', 'backup.public_root' => $base.'/public',
    'backup.daily' => false, 'backup.uapi' => null, 'backup.account.used' => null, 'backup.account.disk_bytes' => null]);
DB::purge('sqlite');
DB::statement('CREATE TABLE entries (id INTEGER PRIMARY KEY, title TEXT)');
$manager = new FullBackup;
$measure = static function () use ($manager) {
    $tree = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($manager->directory(), FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    $count = $size = 0;
    foreach ($tree as $file) {
        $count++;
        $size += $file->isFile() ? $file->getSize() : 0;
    }

    return [$count, $size];
};
$start = $measure();
for ($n = 1; $n <= 3; $n++) {
    DB::table('entries')->insert(['title' => 'اختبار '.$n]);
    $manager->run('queue', null, 7);
    $job = $manager->state()['job'];
    assert($job['status'] === 'Pending');
    $manager->run('tick');
    $manager->run('tick');
    assert($manager->state()['job']['id'] === $job['id']);
    assert(count($manager->rows()) === min(2, $n));
}
$before = $measure();
foreach (array_keys($manager->rows()) as $offset => $id) {
    for ($i = 0; $i < 2; $i++) {
        $manager->run('restore', $id);
        $trial = $manager->directory().'/recovery-'.$id;
        assert(! file_exists($trial.'/app/database/fixture.sqlite'));
        assert(file_get_contents($trial.'/app/database/other.sqlite') === 'auxiliary');
        assert(! file_exists($trial.'/app/storage/logs/private.log'));
        assert(! file_exists($trial.'/app/storage/app/backup-manager'));
        assert(file_get_contents($trial.'/app/storage/app/private/upload') === 'صورة خاصة');
        assert((new PDO('sqlite:'.$trial.'/db'))->query('SELECT COUNT(*) FROM entries')->fetchColumn() === $offset + 2);
        $manager->run('close-stage', $id);
        assert(! file_exists($trial));
    }
}
for ($i = 0; $i < 100; $i++) {
    $plan = $manager->run('preview');
    $manager->run('cleanup', null, 0, ['digest' => $plan['digest']]);
}
assert(count($manager->rows()) === 2);
assert(count($manager->state()['events']) === 64);
$manager->run('queue', null, 7);
$op = $manager->state()['job']['op'];
$manager->run('cancel', null, 7, ['op' => $op]);
$manager->run('tick');
assert($manager->state()['job']['status'] === 'Cancelled');
$manager->run('queue', null, 7);
foreach (['cancel', 'resume-create'] as $action) {
    try {
        $manager->run($action, null, 7, ['op' => $op]);
        throw new LogicException('Stale operation accepted');
    } catch (RuntimeException $e) {
        assert($manager->state()['job']['status'] === 'Pending');
    }
}
$manager->run('resume-create', null, 7, ['op' => $manager->state()['job']['op']]);
assert($manager->state()['job']['status'] === 'Completed');
assert(count($manager->state()['events']) === 64);
assert($before[0] === $measure()[0]);
config(['backup.account.used' => 199999]);
try {
    $manager->run('create');
    throw new LogicException('Quota was not enforced');
} catch (RuntimeException $e) {
    assert(str_contains($e->getMessage(), 'headroom'));
}
assert(count($manager->rows()) === 2 && $manager->state()['job']['status'] === 'Failed');
assert($before[0] === $measure()[0]);
echo json_encode(compact('site', 'start', 'before') + ['after' => $measure(), 'restores' => 4, 'cleanups' => 100])."\n";

$id = array_key_last($manager->rows());
$manager->run('export', $id);
$archive = $manager->directory().'/'.$id.'.tar.gz';
$recover = static function (string $mode, string $dest) use ($root, $archive): int {
    $process = new Process([PHP_BINARY, dirname(__DIR__).'/scripts/backup-recover.php',
        $mode, $root.'/key', $archive, $dest]);

    return $process->run();
};
mkdir($root.'/import', 0700);
mkdir($root.'/foreign', 0700);
assert($recover($site === 'me' ? 'main' : 'me', $root.'/foreign') !== 0);
assert(! is_dir($root.'/foreign/stage'));
assert($recover($site, $root.'/import') === 0);
assert($recover($site, $root.'/import') !== 0);
assert((new PDO('sqlite:'.$root.'/import/stage/db'))->query('SELECT COUNT(*) FROM entries')->fetchColumn() === 3);

config(['backup.account.used' => null]);
$manager->run('settings', null, 7, ['keep' => 2, 'history' => 0, 'daily' => true, 'hour' => 5, 'early' => 55]);
assert($manager->state()['early'] === 55);
$oldZone = date_default_timezone_get();
date_default_timezone_set('America/New_York');
$moment = static function (string $utc): void {
    Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
};
$before = $manager->rows();
$moment('2036-11-02 04:55');
$manager->run('tick');
assert($manager->rows() === $before);
$moment('2036-11-02 05:30');
$manager->run('tick');
$first = $manager->rows();
assert(count($first) === 2 && $first !== $before);
$moment('2036-11-02 06:30');
$manager->run('tick');
assert($manager->rows() === $first);
$moment('2036-11-05 14:00');
$handle = fopen($manager->directory().'/operations.lock', 'c');
assert(flock($handle, LOCK_EX | LOCK_NB));
try {
    $manager->run('tick');
    throw new LogicException('Concurrent scheduler entered');
} catch (RuntimeException $error) {
    assert($error->getMessage() === 'Operation in progress');
}
fclose($handle);
$manager->run('tick');
$after = $manager->rows();
assert(count(array_intersect_key($first, $after)) === 1);
$manager->run('tick');
assert($manager->rows() === $after);
assert($manager->state()['lastDaily'] === '2036-11-05');
$moment('2036-11-04 14:00');
$manager->run('tick');
assert($manager->rows() === $after);
Carbon::setTestNow();
date_default_timezone_set($oldZone);
echo "UTC, repeated DST hour, clock reversal, missed schedule, overlapping and released locks passed\n";
