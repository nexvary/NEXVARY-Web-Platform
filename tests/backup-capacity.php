<?php

declare(strict_types=1);

use App\Support\BackupManager;

require __DIR__.'/../app/Support/BackupManager.php';

[$script, $path, $phase] = $argv;
if (ini_get('zend.assertions') !== '1' || realpath($path) !== $path || ! in_array($phase, ['seed', 'blocked', 'recover'], true)) {
    throw new RuntimeException('Require isolated capacity fixture');
}
if ($phase === 'seed') {
    assert(scandir($path) === ['.', '..']);
    mkdir($path.'/source/old-vendor', 0700, true);
    file_put_contents($path.'/source/ledger.json', '[]');
    file_put_contents($path.'/key', random_bytes(48));
}
$vault = new BackupManager($path.'/vault', 'main', file_get_contents($path.'/key'));
if ($phase === 'seed') {
    foreach (['first', 'second'] as $name) {
        file_put_contents($path.'/source/old-vendor/autoload.php', $name);
        $vault->create(bin2hex(random_bytes(12)), $path.'/source', $name, 'target');
    }
    $vault->protect(array_key_first($vault->rows()), true);
    file_put_contents($path.'/receipts', json_encode($vault->rows(), JSON_THROW_ON_ERROR));
    exit;
}
$prior = json_decode(file_get_contents($path.'/receipts'), true, flags: JSON_THROW_ON_ERROR);
if ($phase === 'blocked') {
    try {
        $vault->create(bin2hex(random_bytes(12)), $path.'/source', 'third', 'target');
        throw new LogicException('Expected archive write refusal');
    } catch (RuntimeException $failure) {
        echo $failure->getMessage()."\n";
    }
}
assert(count($prior) === 2 && $prior === $vault->rows());
foreach (array_keys($prior) as $i => $id) {
    $dest = $phase === 'recover' ? $path.'/restored-'.$i : null;
    $vault->verify($id, $dest);
    if ($dest) {
        assert(file_get_contents($dest.'/old-vendor/autoload.php') === ['first', 'second'][$i]);
    }
}
echo "$phase both receipts and contents verified\n";
