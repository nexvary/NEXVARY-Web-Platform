<?php

declare(strict_types=1);

use App\Support\BackupManager;

require __DIR__.'/../app/Support/BackupManager.php';
require __DIR__.'/../app/Support/BackupPolicy.php';

if (! function_exists('pcntl_fork') || ! function_exists('posix_setrlimit')
    || ini_get('zend.assertions') !== '1' || ! isset($argv[1]) || realpath($argv[1]) !== $argv[1]
    || scandir($argv[1]) !== ['.', '..']) {
    throw new RuntimeException('Require assertions, pcntl, posix and empty isolated directory');
}
$base = $argv[1];
$vault = new BackupManager($base.'/vault', 'main', random_bytes(32));
$source = $base.'/source';
mkdir($source.'/old-vendor', 0700, true);
file_put_contents($source.'/old-vendor/autoload.php', 'original vendor');
file_put_contents($source.'/ledger.json', '[]');
foreach (['1', '2'] as $version) {
    $vault->create(bin2hex(random_bytes(12)), $source, $version, $version.'a');
}
$old = $vault->rows();
$large = fopen($source.'/large', 'xb');
for ($i = 0; $i < 256; $i++) {
    fwrite($large, random_bytes(65536));
}
fclose($large);
$run = static function (Closure $action, ?string $signal = null): void {
    $pid = pcntl_fork();
    if ($pid < 0) {
        throw new RuntimeException('Cannot start isolated fixture');
    }
    if (! $pid) {
        try {
            $action();
            exit(1);
        } catch (Throwable) {
            exit(42);
        }
    }
    if ($signal !== null) {
        for ($i = 0; $i < 20000; $i++) {
            clearstatcache();
            $files = glob($signal);
            if ($files && filesize($files[0]) > 65536) {
                posix_kill($pid, SIGKILL);
                break;
            }
            usleep(1000);
        }
    }
    pcntl_waitpid($pid, $status);
    assert($signal ? pcntl_wifsignaled($status) && pcntl_wtermsig($status) === SIGKILL : pcntl_wexitstatus($status) === 42);
};
$run(static function () use ($vault, $source) {
    pcntl_signal(SIGXFSZ, SIG_IGN);
    assert(posix_setrlimit(POSIX_RLIMIT_FSIZE, 524288, 524288));
    @$vault->create(bin2hex(random_bytes(12)), $source, '2', '3');
});
echo "Final write cap rejected\n";
chmod($base.'/vault', 0500);
try {
    $run(static fn () => @$vault->create(bin2hex(random_bytes(12)), $source, '2', '3'));
} finally {
    chmod($base.'/vault', 0700);
}
echo "Read-only vault rejected\n";
$id = bin2hex(random_bytes(12));
$run(static fn () => $vault->create($id, $source, '2', '3'), $base.'/vault/'.$id.'.zip.part*');
foreach (array_keys($old) as $key) {
    $vault->verify($key);
}
assert(count($vault->rows()) === 2);
echo "Compression killed, both receipts verified\n";
$vendor = $base.'/vendor';
mkdir($vendor);
file_put_contents($vendor.'/autoload.php', 'content');
$id = bin2hex(random_bytes(12));
$expected = $vault->create($id, $source, '2', '3', $vendor);
$dest = $base.'/trial';
$run(static fn () => $vault->resumeTrial($id, $dest), $dest.'/large');
$vault->resumeTrial($id, $dest);
assert(BackupManager::inventory($dest) === $expected);
$vault->activate($id);
assert($vault->cleanup(true)['inodes'] === 1);
echo "16 MiB extraction killed, resumed and verified\n";
