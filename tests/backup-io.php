<?php

declare(strict_types=1);

// Standalone process only. Model filesystem failures without filling a shared disk.

namespace App\Support;

use LogicException;
use RuntimeException;

require __DIR__.'/../app/Support/BackupManager.php';
require __DIR__.'/../app/Support/BackupPolicy.php';

function fwrite($stream, string $data): int|false
{
    return match ($GLOBALS['fault']) {
        'ENOSPC', 'EDQUOT' => false,
        'short' => \fwrite($stream, $data, 3),
        default => \fwrite($stream, $data),
    };
}

function rename(string $from, string $to): bool
{
    if (($GLOBALS['fault'] === 'commit' && str_ends_with($to, 'registry.json'))
        || ($GLOBALS['fault'] === 'publish' && str_ends_with($to, '.zip'))) {
        return false;
    }

    return \rename($from, $to);
}

function unlink(string $path): bool
{
    return ! ($GLOBALS['fault'] === 'expire' && str_ends_with($path, '.zip')) && \unlink($path);
}

$root = $argv[1] ?? '';
if (ini_get('zend.assertions') !== '1' || realpath($root) !== $root || scandir($root) !== ['.', '..']) {
    throw new LogicException('Require assertions and a new empty private directory');
}
$fault = null;
mkdir($root.'/source/old-vendor', 0700, true);
file_put_contents($root.'/source/ledger.json', '[]');
file_put_contents($root.'/source/old-vendor/autoload.php', 'fixture');
$key = random_bytes(48);
$open = static fn () => new BackupManager($root.'/vault', 'main', $key);
$vault = $open();
for ($i = 0; $i < 3; $i++) {
    $vault->create(bin2hex(random_bytes(12)), $root.'/source', 'a', 'b');
}
$prior = $vault->rows();
$ids = array_keys($prior);
foreach (['ENOSPC', 'EDQUOT', 'short', 'commit', 'publish'] as $fault) {
    try {
        if ($fault === 'publish') {
            $vault->create(bin2hex(random_bytes(12)), $root.'/source', 'a', 'b');
        } else {
            $vault->protect($ids[1], true);
        }
        throw new LogicException('Injected failure ignored');
    } catch (RuntimeException $e) {
        assert($e->getMessage() === ($fault === 'publish' ? 'Archive publication failed' : 'Registry commit failed'));
    }
    $vault = $open();
    assert($vault->rows() === $prior);
    assert(! glob($root.'/vault/registry.json.*'));
    foreach ($ids as $id) {
        $vault->verify($id);
    }
}
$fault = 'expire';
for ($i = 0; $i < 30; $i++) {
    try {
        $open()->cleanup(true);
        throw new LogicException('Unlink failure ignored');
    } catch (RuntimeException $e) {
        assert($e->getMessage() === 'Expired archive retained');
    }
    assert($open()->rows()[$ids[0]]['status'] === 'EXPIRING');
}
$fault = null;
assert($open()->cleanup(true)['ids'] === [$ids[0]]);
assert($open()->rows() === array_slice($prior, 1, null, true));
foreach (array_slice($ids, 1) as $id) {
    $open()->verify($id);
}
echo "Simulated write, quota, publication, commit and 30 expiration failures passed\n";

// Simulate a restart with unknown remnants and an interrupted index commit.
$dir = $root.'/vault';
foreach (['orphan.zip', 'job.zip.part', 'job.zip.part.local', 'unknown'] as $file) {
    file_put_contents($dir.'/'.$file, 'preserve');
}
$inventory = BackupManager::inventory($dir);
for ($n = 0; $n < 100; $n++) {
    $vault = $open();
    assert($vault->reviewRequired());
    try {
        $vault->create(bin2hex(random_bytes(12)), $root.'/source', 'a', 'b');
        throw new LogicException('Unbounded publication');
    } catch (RuntimeException $error) {
        assert($error->getMessage() === 'Recovery storage needs inspection');
    }
    assert(BackupManager::inventory($dir) === $inventory);
}
file_put_contents($dir.'/registry.json.next', 'interrupted');
for ($n = 0; $n < 10; $n++) {
    try {
        @$open()->protect($ids[1], true);
        throw new LogicException('Overwrote interrupted state');
    } catch (RuntimeException $error) {
        assert($error->getMessage() === 'Registry commit failed');
    }
}
assert(file_get_contents($dir.'/registry.json.next') === 'interrupted');
foreach (array_slice($ids, 1) as $id) {
    $open()->verify($id, $root.'/recovered-'.$id);
}
echo "100 blocked restarts, fixed journal slot and both extractions passed\n";
