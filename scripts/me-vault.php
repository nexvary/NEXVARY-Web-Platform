<?php

declare(strict_types=1);

use App\Support\BackupManager;
use App\Support\StorageHealthMonitor;

// Internal bridge. me-update.py passes the already locked descriptor on stdin.
if (PHP_SAPI !== 'cli' || ! flock(STDIN, LOCK_EX | LOCK_NB)) {
    exit(1);
}
umask(0077);
$support = is_dir(__DIR__.'/app/Support') ? __DIR__.'/app/Support' : __DIR__.'/../app/Support';
require $support.'/BackupManager.php';
require $support.'/BackupPolicy.php';
require $support.'/StorageHealthMonitor.php';

[, $root, $action, $id] = $argv;
$store = $root.'/me-backups';
$key = $root.'/me-backup.key';
if (realpath($store) !== $store || is_link($store.'/.lock')
    || fstat(STDIN)['ino'] !== fileinode($store.'/.lock')
    || fstat(STDIN)['dev'] !== stat($store.'/.lock')['dev']
    || ! is_file($key) || is_link($key) || (fileperms($key) & 0777) !== 0600) {
    throw new RuntimeException('Check vault lock and private backup key');
}
$vault = new BackupManager($store.'/vault-v1', 'me', file_get_contents($key));
$keep = (int) (getenv('BACKUP_KEEP') ?: 2);
$history = (int) (getenv('BACKUP_HISTORY') ?: 0);
$result = match ($action) {
    'create' => (bool) $vault->create($id, $store.'/'.$argv[4], $argv[5], $argv[6]),
    'retire-attempt' => $vault->retireAttempt($id, 'VERIFIED'),
    'extract' => $vault->verify($id, $store.'/'.$argv[4].'/snapshot'),
    'list' => $vault->rows(),
    'discover' => StorageHealthMonitor::discover($store),
    'verify' => $vault->inspect($id),
    'cleanup', 'preview' => $vault->cleanup($action === 'cleanup', $keep, $history),
    'protect', 'unprotect' => $vault->protect($id, $action === 'protect'),
};
echo json_encode($result, JSON_THROW_ON_ERROR);
