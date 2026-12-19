<?php

use App\Support\BackupManager;

require __DIR__.'/../app/Support/BackupManager.php';
require __DIR__.'/../app/Support/BackupPolicy.php';
$base = $argv[1] ?? '';
if (realpath($base) !== $base || scandir($base) !== ['.', '..'] || ini_get('zend.assertions') !== '1') {
    throw new RuntimeException('Require new private root and assertions');
}
$source = $base.'/files';
mkdir($source.'/old-vendor', 0700, true);
file_put_contents($source.'/old-vendor/autoload.php', 'vendor');
file_put_contents($source.'/ledger.json', '[]');
for ($i = 0; $i < 5000; $i++) {
    file_put_contents($source.'/entry-'.$i, random_bytes(64));
}
$vault = new BackupManager($base.'/vault', 'main', random_bytes(32));
$id = bin2hex(random_bytes(12));
$inventory = $vault->create($id, $source, '1', '2');
$vault->verify($id, $base.'/trial');
assert(BackupManager::inventory($base.'/trial') === $inventory);
echo count($inventory).' entries, '.$vault->rows()[$id]['bytes']." archive bytes, inventory identical\n";
