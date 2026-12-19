<?php

declare(strict_types=1);

use App\Support\BackupManager;
use App\Support\BackupPolicy;
use App\Support\StorageHealthMonitor;

foreach (['BackupManager', 'BackupPolicy', 'StorageHealthMonitor'] as $class) {
    require __DIR__.'/../app/Support/'.$class.'.php';
}

function refused(Closure $operation): void
{
    try {
        $operation();
        throw new LogicException('Expected rejection');
    } catch (RuntimeException) {
        // Expected.
    }
}

$root = $argv[1];
$key = random_bytes(32);
$site = 'main';
$dir = $root.'/store';
$vault = new BackupManager($dir, $site, $key);
$source = $root.'/source';
mkdir($source.'/old-vendor', 0700, true);
file_put_contents($source.'/ledger.json', '[]');
file_put_contents($source.'/old-vendor/autoload.php', 'vendor');
file_put_contents($root.'/mail', 'protected');
$ids = [];
for ($i = 0; $i < 4; $i++) {
    $ids[] = $id = bin2hex(random_bytes(12));
    $vault->create($id, $source, (string) $i, (string) ($i + 1));
}
assert(BackupPolicy::expired($vault->rows(), 2, 2) === []);
assert(BackupPolicy::expired($vault->rows(), 2, 1) === [$ids[0]]);
refused(fn () => BackupPolicy::expired($vault->rows(), 1));
$vault->protect($ids[0], true);
assert($vault->cleanup(true)['ids'] === []);
$full = array_map(static fn ($row) => array_replace($row, ['type' => 'full']), $vault->rows());
assert(BackupPolicy::expired($full) === [$ids[1]]);
$vault->protect($ids[0], false);
assert($vault->cleanup()['ids'] === array_slice($ids, 0, 2));
assert(count($vault->rows()) === 4);
refused(fn () => $vault->verify('../mail'));
refused(fn () => new BackupManager($dir, 'me', $key));
refused(fn () => new BackupManager($dir, 'main', random_bytes(32)));
symlink($root.'/mail', $source.'/link');
refused(fn () => $vault->create(bin2hex(random_bytes(12)), $source, '4', '5'));
unlink($source.'/link');
$path = $vault->path($ids[3]);
rename($path, $path.'.saved');
symlink($root.'/mail', $path);
refused(fn () => $vault->cleanup(true));
assert(is_file($vault->path($ids[0])));
assert(file_get_contents($root.'/mail') === 'protected');
unlink($path);
rename($path.'.saved', $path);
file_put_contents($dir.'/unknown', 'protected');
assert($vault->cleanup(true)['inodes'] === 2);
assert(file_get_contents($dir.'/unknown') === 'protected');
assert((fileperms($path) & 0777) === 0600);
file_put_contents($path, 'broken');
refused(fn () => $vault->inspect($ids[3]));
assert((new BackupManager($dir, $site, $key))->rows()[$ids[3]]['status'] === 'QUARANTINED');
file_put_contents($dir.'/registry.json', json_encode(['[]', 'invalid']));
refused(fn () => new BackupManager($dir, $site, $key));
assert(StorageHealthMonitor::measure($dir, [])['level'] === 'unknown');
$historic = 'Nexvary-Me-8-snapshots-20261219-1797691530081.tar.gz';
touch($dir.'/'.$historic);
assert(StorageHealthMonitor::discover($dir)[$historic] === 'protected');
echo "Safety suite passed\n";
assert(StorageHealthMonitor::parseAccount([], 'invalid') === []);
assert(StorageHealthMonitor::parseAccount([], '{"result":{"status":0,"data":[]}}') === []);
$stats = StorageHealthMonitor::parseAccount([], '{"result":{"status":1,"data":[{"id":"fileusage","count":"187000"}]}}');
assert($stats['used'] === 187000 && $stats['source'] === 'cPanel');
echo "Offline account parser passed\n";
