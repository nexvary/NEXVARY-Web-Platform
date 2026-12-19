<?php

use App\Support\BackupManager;

require __DIR__.'/../app/Support/BackupManager.php';
require __DIR__.'/../app/Support/BackupPolicy.php';

$base = $argv[1];
$key = random_bytes(32);
foreach (['main', 'me'] as $site) {
    $source = "$base/source-$site";
    foreach (['ledger.json', 'old-vendor/autoload.php', 'manifest', 'db', 'nexvary_me/.env', 'nexvary_me/artisan', 'public_html/index.php', 'nexvary_me/vendor/autoload.php'] as $name) {
        if (! is_dir(dirname("$source/$name"))) {
            mkdir(dirname("$source/$name"), 0700, true);
        }
        file_put_contents("$source/$name", random_bytes(100));
    }
    for ($i = 0; $i < 30; $i++) {
        $vault = new BackupManager("$base/$site", $site, $key);
        $id = bin2hex(random_bytes(12));
        file_put_contents("$source/db", random_bytes(100000));
        $expected = $vault->create($id, $source, (string) $i, (string) ($i + 1));
        $vault->cleanup(true);
        assert(count($vault->rows()) === min(2, $i + 1));
        if ($i === 28) {
            $old = [$id, $expected];
        }
    }
    for ($i = 0; $i < 100; $i++) {
        assert($vault->cleanup(true)['inodes'] === 0);
    }
    $vault->verify($old[0], "$base/restored-$site");
    assert(BackupManager::inventory("$base/restored-$site") === $old[1]);
    assert(count(scandir("$base/$site")) === 5);
    echo "$site 30 archives, 100 cleanups, 2 retained, older restored\n";
    file_put_contents($vault->path($id), 'corrupt');
    try {
        $vault->cleanup(true);
        throw new LogicException('Corruption missed');
    } catch (RuntimeException) {
        assert(is_file($vault->path($old[0])));
    }
}
