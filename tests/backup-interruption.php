<?php

declare(strict_types=1);

namespace App\Support;

use LogicException;

require __DIR__.'/../app/Support/BackupManager.php';
require __DIR__.'/../app/Support/BackupPolicy.php';

function interruptAt(string $point): void
{
    if (($GLOBALS['point'] ?? '') === $point) {
        posix_kill(getmypid(), SIGKILL);
    }
}

function rename(string $source, string $dest): bool
{
    $step = str_ends_with($dest, '.zip') ? 'archive' : 'registry';
    interruptAt('before-'.$step);
    $done = \rename($source, $dest);
    interruptAt('after-'.$step);

    return $done;
}

function unlink(string $file): bool
{
    interruptAt('before-unlink');
    $done = \unlink($file);
    interruptAt('after-unlink');

    return $done;
}

function hash_update($context, string $data): bool
{
    interruptAt('digest');

    return \hash_update($context, $data);
}

function fwrite($stream, string $data): int|false
{
    $written = \fwrite($stream, $data);
    interruptAt('restore');

    return $written;
}

$root = $argv[1] ?? '';
if (ini_get('zend.assertions') !== '1' || realpath($root) !== $root || scandir($root) !== ['.', '..'] || ! function_exists('pcntl_fork')) {
    throw new LogicException('Require pcntl, assertions and empty disposable root');
}
foreach (['main', 'me'] as $site) {
    foreach (['digest', 'before-archive', 'after-archive', 'before-registry', 'after-registry', 'restore', 'before-unlink', 'after-unlink'] as $stage) {
        $dir = "$root/$site-$stage";
        $src = "$dir/src";
        $files = $site === 'main' ? ['ledger.json', 'old-vendor/autoload.php'] : ['manifest', 'db', 'nexvary_me/.env', 'nexvary_me/artisan', 'nexvary_me/vendor/autoload.php', 'public_html/index.php'];
        foreach ($files as $path) {
            if (! is_dir(dirname("$src/$path"))) {
                mkdir(dirname("$src/$path"), 0700, true);
            }
            file_put_contents("$src/$path", 'isolated');
        }
        $key = random_bytes(48);
        $open = static fn () => new BackupManager("$dir/store", $site, $key);
        $vault = $open();
        $expire = str_ends_with($stage, 'unlink');
        if ($expire) {
            $vault->create(bin2hex(random_bytes(12)), $src, 'obsolete', '0');
        }
        foreach (['1', '2'] as $version) {
            file_put_contents("$src/".$files[0], $version);
            $vault->create(bin2hex(random_bytes(12)), $src, $version, $version.'a');
        }
        $pair = array_slice($vault->rows(), -2, null, true);
        $vault->protect(array_key_first($pair), true);
        $pair = array_slice($vault->rows(), -2, null, true);
        $pid = pcntl_fork();
        if ($pid === 0) {
            $point = $stage;
            if ($expire) {
                $vault->cleanup(true);
            } elseif ($stage === 'restore') {
                $vault->verify(array_key_last($pair), "$dir/incomplete");
            } else {
                $vault->create(bin2hex(random_bytes(12)), $src, '3', '4');
            }
            exit(2);
        }
        assert($pid > 0 && pcntl_waitpid($pid, $status) === $pid);
        assert(pcntl_wifsignaled($status) && pcntl_wtermsig($status) === SIGKILL);
        $reopened = $open();
        if ($expire) {
            $reopened->cleanup(true);
            assert($reopened->rows() === $pair);
        }
        foreach ($pair as $id => $row) {
            assert($reopened->rows()[$id] === $row);
            $reopened->verify($id, "$dir/$id");
            assert(file_get_contents("$dir/$id/".$files[0]) === $row['source']);
        }
        echo "$site $stage both original archives restored after restart\n";
    }
}
