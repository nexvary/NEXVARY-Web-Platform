<?php

declare(strict_types=1);

use App\Support\BackupDatabase;
use App\Support\BackupManager;
use Symfony\Component\Process\Process;

if (PHP_SAPI !== 'cli' || $argc !== 5) {
    exit(2);
}
require dirname(__DIR__).'/vendor/autoload.php';
umask(0077);
[, $site, $key, $archive, $dest] = $argv;
try {
    if (! in_array($site, ['main', 'me'], true) || realpath($key) !== $key || ! is_file($key)
        || (fileperms($key) & 0777) !== 0600 || filesize($key) < 32 || filesize($key) > 4096
        || realpath($archive) !== $archive || ! is_file($archive) || filesize($archive) > 25000000000
        || ! preg_match('/^([a-f0-9]{24})\.tar\.gz$/D', basename($archive), $match)
        || realpath($dest) !== $dest || ! is_dir($dest) || (fileperms($dest) & 0777) !== 0700
        || scandir($dest) !== ['.', '..'] || str_starts_with($dest.'/', dirname(__DIR__).'/')) {
        throw new RuntimeException;
    }
    $id = $match[1];
    $dir = $dest.'/source';
    if (! mkdir($dir, 0700)) {
        throw new RuntimeException;
    }
    // Only copy named streams to fixed private files. Never apply TAR paths or attributes.
    $copy = static function (string $name, int $limit) use ($archive, $dir) {
        if ($limit < 1 || $limit > 25000000000 || disk_free_space($dir) < $limit + 33554432) {
            throw new RuntimeException;
        }
        $out = fopen($dir.'/'.$name, 'xb');
        try {
            $read = new Process(['tar', '-xOzf', $archive, '--', $name], null, ['TAR_OPTIONS' => false], null, 600);
            $read->disableOutput();
            $read->mustRun(static function ($type, $data) use ($out, &$limit) {
                if ($type !== Process::OUT || ($limit -= strlen($data)) < 0 || fwrite($out, $data) !== strlen($data)) {
                    throw new RuntimeException;
                }
            });
            if (! fflush($out) || ! fsync($out)) {
                throw new RuntimeException;
            }
        } finally {
            fclose($out);
        }
    };
    $copy('registry.json', 4194304);
    $secret = hash_hkdf('sha256', file_get_contents($key), 32, 'full-v1/'.$site);
    $vault = new BackupManager($dir, $site, $secret);
    $row = $vault->rows()[$id] ?? null;
    if (! $row || $row['status'] !== 'VERIFIED' || ! $row['eligible'] || $row['site'] !== $site || $row['type'] !== 'full') {
        throw new RuntimeException;
    }
    $copy($id.'.zip', $row['bytes']);
    $vault->checkReceipt($id);
    $stage = $dest.'/stage';
    $vault->verify($id, $stage);
    $manifest = json_decode(file_get_contents($stage.'/manifest'), true, flags: JSON_THROW_ON_ERROR);
    if ($manifest['site'] !== $site || $manifest['schema'] !== 1
        || ! hash_equals($manifest['database']['sha256'], hash_file('sha256', $stage.'/db'))) {
        throw new RuntimeException;
    }
    if ($manifest['database']['driver'] === 'sqlite') {
        BackupDatabase::checkSqlite($stage.'/db');
    }
    echo "Verified private stage. Check database import and application health before any use.\n";
} catch (Throwable) {
    fwrite(STDERR, "Recovery refused. Keep the private destination isolated for review.\n");
    exit(1);
}
