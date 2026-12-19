<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

final class FullBackup
{
    private string $root;
    private string $secret;
    private string $site;
    private string $web;

    public function __construct()
    {
        $this->site = config('nexvary.personal') ? 'me' : 'main';
        $public = dirname(base_path()).'/public_html';
        $this->web = rtrim(config('backup.public_root') ?: (is_file($public.'/index.php') ? $public : public_path()), '/');
        $key = config('backup.key_file');
        if (! $key || realpath($key) !== $key || ! is_file($key) || (fileperms($key) & 0777) !== 0600
            || filesize($key) < 32 || filesize($key) > 4096 || realpath($this->web) !== $this->web
            || str_starts_with($key, base_path().'/') || str_starts_with($key, $this->web.'/')
            || str_starts_with(base_path().'/', $this->web.'/')) {
            throw new RuntimeException('Require independent private recovery key and canonical roots');
        }
        $this->secret = hash_hkdf('sha256', file_get_contents($key), 32, 'full-v1/'.$this->site);
        if ($this->site === 'me') {
            $this->privateDirectory(dirname(base_path()).'/me-backups');
        }
        $this->root = $this->site === 'me' ? dirname(base_path()).'/me-backups/full' : storage_path('app/backup-manager');
        if (realpath(storage_path('app')) !== storage_path('app')) {
            throw new RuntimeException('Noncanonical storage');
        }
        $this->privateDirectory($this->root);
    }

    public function directory(): string
    {
        return $this->root;
    }

    private function privateDirectory(string $dir): void
    {
        if ((! file_exists($dir) && ! mkdir($dir, 0700)) || ! is_dir($dir)
            || realpath($dir) !== $dir || (fileperms($dir) & 0777) !== 0700) {
            throw new RuntimeException('Unsafe workspace');
        }
    }

    private function lock(string $file)
    {
        if (is_link($file) || ! ($handle = fopen($file, 'c')) || ! flock($handle, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Operation in progress');
        }

        return $handle;
    }

    private function vault(): BackupManager
    {
        return new BackupManager($this->root.'/vault-v1', $this->site, $this->secret);
    }

    public function state(): array
    {
        $file = $this->root.'/operations.json';
        $initial = ['events' => [], 'daily' => config('backup.daily'), 'keep' => config('backup.keep'),
            'history' => config('backup.history'), 'heartbeat' => null, 'lastDaily' => null];
        if (is_link($file)) {
            throw new RuntimeException('Unsafe operations file');
        }
        if (! file_exists($file)) {
            return $initial;
        }
        [$data, $mac] = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        if (! hash_equals(hash_hmac('sha256', $data, $this->secret), $mac)) {
            throw new RuntimeException('Operation journal authentication failed');
        }

        return json_decode($data, true, flags: JSON_THROW_ON_ERROR) + $initial;
    }

    private function save(array $state): void
    {
        $data = json_encode($state, JSON_THROW_ON_ERROR);
        $encoded = json_encode([$data, hash_hmac('sha256', $data, $this->secret)], JSON_THROW_ON_ERROR);
        $file = $this->root.'/operations.json';
        $temp = $file.'.next';
        if (is_link($temp) || (file_exists($temp) && (! is_file($temp) || fileinode($temp) === @fileinode($file)))) {
            throw new RuntimeException('Unsafe journal file');
        }
        $out = fopen($temp, 'c');
        if (! $out || fstat($out)['nlink'] !== 1 || ! ftruncate($out, 0) || ! chmod($temp, 0600)
            || fwrite($out, $encoded) !== strlen($encoded) || ! fflush($out) || ! fsync($out)
            || ! fclose($out) || ! rename($temp, $file)) {
            throw new RuntimeException('Cannot commit operation');
        }
    }

    private function mark(array &$state, string $status): void
    {
        $state['job']['status'] = $status;
        $state['job']['at'] = gmdate('c');
        $state['events'][] = $state['job'];
        $state['events'] = array_slice($state['events'], -64);
        $this->save($state);
    }

    public function rows(): array
    {
        return $this->vault()->rows();
    }

    private function sources(): array
    {
        $files = [];
        $walk = function (string $dir, string $name) use (&$walk, &$files): void {
            if (is_link($dir) || realpath($dir) !== $dir || (! is_dir($dir) && ! is_file($dir))) {
                throw new RuntimeException('Unsupported recovery input');
            }
            if (is_file($dir)) {
                $files[$name] = $dir;
                return;
            }
            $files[$name] = null;
            foreach (new \FilesystemIterator($dir) as $item) {
                $child = $name.'/'.$item->getFilename();
                if (in_array($child, ['app/storage/app/updates', 'app/storage/app/backup-manager',
                    'app/storage/framework', 'app/storage/logs', 'app/bootstrap/cache'], true)
                    || preg_match('~^app/database/[^/]+\\.sqlite(?:-.*)?$~D', $child)) {
                    continue;
                }
                $walk($item->getPathname(), $child);
            }
        };
        $files['app'] = null;
        foreach (['app', 'bootstrap', 'config', 'database', 'lang', 'resources', 'routes', 'storage',
            'vendor', 'artisan', 'composer.json', 'composer.lock', '.env', 'NEXVARY-RELEASE.json',
            'PersonalRelease.php', 'me-update.py', 'me-vault.php'] as $name) {
            if (file_exists(base_path($name))) {
                $walk(base_path($name), 'app/'.$name);
            }
        }
        if ($this->web !== public_path() && is_dir(public_path('build'))) {
            $files['app/public'] = null;
            $walk(public_path('build'), 'app/public/build');
        }
        $walk($this->web, 'web');
        $parent = dirname(base_path());
        foreach (['me-trust.pub', 'me-history.jsonl'] as $name) {
            if ($this->site === 'me' && is_file($parent.'/'.$name)) {
                $walk($parent.'/'.$name, $name);
            }
        }

        return $files;
    }

    private function validate(string $path): array
    {
        $manifest = json_decode(file_get_contents($path.'/manifest'), true, flags: JSON_THROW_ON_ERROR);
        if ($manifest['site'] !== $this->site || $manifest['schema'] !== 1
            || ! hash_equals($manifest['database']['sha256'], hash_file('sha256', $path.'/db'))) {
            throw new RuntimeException('Recovery content differs');
        }
        if ($manifest['database']['driver'] === 'sqlite') {
            BackupDatabase::checkSqlite($path.'/db');
        }

        return $manifest;
    }

    private function create(BackupManager $vault, array &$state): void
    {
        $id = $state['job']['id'];
        $scratch = $this->root.'/input-'.$id;
        if (is_dir($scratch) && ! isset($vault->rows()[$id])) {
            $this->clearInputs($id);
        }
        $this->privateDirectory($scratch);
        if (! isset($vault->rows()[$id])) {
            if (file_exists($vault->path($id)) || file_exists($vault->path($id).'.part')) {
                throw new RuntimeException('Interrupted publication requires quarantine');
            }
            $files = $this->sources();
            $bytes = array_sum(array_map('filesize', array_filter($files)));
            $limits = StorageHealthMonitor::account(config('backup.account'), config('backup.uapi'));
            if (disk_free_space($scratch) < 2 * $bytes + 33554432
                || ($limits['used'] !== null && $limits['used'] + count($files) + 20 >= $limits['critical'])) {
                throw new RuntimeException('Insufficient backup headroom');
            }
            $connection = DB::connection();
            $database = (new BackupDatabase($connection->getConfig()))->export($connection->getPdo(), $scratch.'/db');
            $version = $this->site === 'me' ? PersonalRelease::VERSION : (is_file(base_path('NEXVARY-RELEASE.json'))
                ? json_decode(file_get_contents(base_path('NEXVARY-RELEASE.json')), true)['version'] : config('updates.current_version'));
            $manifest = json_encode(['schema' => 1, 'site' => $this->site, 'version' => $version, 'database' => $database,
                'split' => $this->web !== public_path(), 'created' => gmdate('c')], JSON_THROW_ON_ERROR);
            if (file_put_contents($scratch.'/manifest', $manifest) !== strlen($manifest)) {
                throw new RuntimeException('Incomplete recovery manifest');
            }
            $vault->create($id, $scratch, $version, $version, null, $files);
        }
        if ($vault->rows()[$id]['status'] === 'VERIFIED') {
            $vault->verify($id);
            $this->clearInputs($id);
            return;
        }
        $this->mark($state, 'Verifying');
        $trial = $this->root.'/trial-'.$id;
        if (! file_exists($trial)) {
            $vault->verify($id, $trial);
        }
        $row = $vault->rows()[$id];
        $files = BackupManager::inventory($trial);
        if (! hash_equals($row['inventory'], hash('sha256', json_encode($files, JSON_THROW_ON_ERROR)))) {
            throw new RuntimeException('Interrupted trial requires review');
        }
        $this->validate($trial);
        if ($row['status'] !== 'PENDING') {
            throw new RuntimeException('Invalid recovery state');
        }
        foreach (array_reverse($files, true) as $name => $hash) {
            $file = $trial.'/'.$name;
            if (is_link($file) || ($hash === null ? ! rmdir($file) : ! unlink($file))) {
                throw new RuntimeException('Retain trial for review');
            }
        }
        rmdir($trial);
        $vault->activate($id);
        $this->clearInputs($id);
        $vault->cleanup(true, $state['keep'], $state['history']);
    }

    private function clearInputs(string $id): void
    {
        $dir = $this->root.'/input-'.$id;
        if (realpath($dir) !== $dir) {
            throw new RuntimeException('Missing private operation directory');
        }
        foreach (['db', 'manifest'] as $name) {
            $file = $dir.'/'.$name;
            if (is_link($file) || (file_exists($file) && (! is_file($file) || ! unlink($file)))) {
                throw new RuntimeException('Cannot retire private input');
            }
        }
        if (! rmdir($dir)) {
            throw new RuntimeException('Unexpected operation data');
        }
    }

    public function run(string $action, ?string $id = null, int $actor = 0, array $options = []): array
    {
        $lock = $this->lock($this->root.'/operations.lock');
        $state = $this->state();
        $updates = $this->site === 'main' ? storage_path('app/updates') : dirname(base_path()).'/me-backups';
        if (! is_dir($updates)) {
            $this->privateDirectory($updates);
        }
        if (realpath($updates) !== $updates) {
            throw new RuntimeException('Invalid installation lock root');
        }
        $install = $this->lock($updates.($this->site === 'main' ? '/install.lock' : '/.lock'));
        if (is_file($updates.'/operation') || app()->isDownForMaintenance()) {
            throw new RuntimeException('Installation recovery in progress');
        }
        $vault = $this->vault();
        $pending = isset($state['job']) && ! in_array($state['job']['status'], ['Completed', 'Failed'], true);
        if ($action === 'tick') {
            $state['heartbeat'] = time();
            $this->save($state);
            if (! $pending && (! $state['daily'] || $state['lastDaily'] === gmdate('Y-m-d'))) {
                return [];
            }
            $action = $pending ? 'resume' : 'create';
        }
        if ($action === 'resume') {
            if (! $pending) {
                return [];
            }
            $action = $state['job']['action'];
            $id = $state['job']['id'];
            if ($state['job']['status'] === 'Quarantined') {
                throw new RuntimeException('Manual recovery review required');
            }
            if ($state['job']['status'] !== 'Pending') {
                $this->mark($state, 'Interrupted');
                if (! in_array($action, ['create', 'verify', 'cleanup'], true)) {
                    $this->mark($state, 'Quarantined');
                    throw new RuntimeException('Interrupted operation requires review');
                }
                $this->mark($state, 'Recovering');
            }
        } else {
            if ($pending) {
                throw new RuntimeException('Complete the existing operation first');
            }
            $id = $action === 'create' || $action === 'queue' ? bin2hex(random_bytes(12)) : $id;
            $state['job'] = ['op' => bin2hex(random_bytes(8)), 'action' => $action === 'queue' ? 'create' : $action,
                'site' => $this->site, 'actor' => $actor, 'id' => $id];
            $this->mark($state, 'Pending');
            if ($action === 'queue') {
                return [];
            }
        }
        if ($action === 'cleanup') {
            $options['digest'] ??= $state['job']['preview'] ?? '';
            $state['job']['preview'] = $options['digest'];
        }
        $this->mark($state, 'Running');
        $result = [];
        try {
            switch ($action) {
                case 'create':
                    $this->create($vault, $state);
                    $state['lastDaily'] = gmdate('Y-m-d');
                    break;
                case 'verify':
                    $vault->inspect($id);
                    break;
                case 'download':
                    $vault->checkReceipt($id);
                    if ($action === 'download') {
                        $result['path'] = $vault->path($id);
                    }
                    break;
                case 'pin':
                case 'unpin':
                    $vault->protect($id, $action === 'pin');
                    break;
                case 'preview':
                case 'cleanup':
                    $result = $vault->cleanup(false, $state['keep'], $state['history']);
                    $digest = hash('sha256', json_encode($result, JSON_THROW_ON_ERROR));
                    if ($action === 'cleanup') {
                        if (! hash_equals($digest, (string) ($options['digest'] ?? ''))) {
                            throw new RuntimeException('Refresh the cleanup preview');
                        }
                        $vault->cleanup(true, $state['keep'], $state['history']);
                    }
                    $result['digest'] = $digest;
                    break;
                case 'settings':
                    if ($options['keep'] < 2 || $options['keep'] > 10 || $options['history'] < 0 || $options['history'] > 3) {
                        throw new RuntimeException('Invalid retention');
                    }
                    $state['keep'] = (int) $options['keep'];
                    $state['history'] = (int) $options['history'];
                    $state['daily'] = (bool) ($options['daily'] ?? false);
                    break;
                case 'export':
                    $vault->checkReceipt($id);
                    BackupTransfer::export($vault, $id, $this->root.'/'.$id.'.tar.gz');
                    break;
                case 'restore':
                    $path = $this->root.'/recovery-'.$id;
                    $vault->checkReceipt($id);
                    if (! file_exists($path)) {
                        $vault->verify($id, $path);
                    }
                    if (! hash_equals($vault->rows()[$id]['inventory'], hash('sha256',
                        json_encode(BackupManager::inventory($path), JSON_THROW_ON_ERROR)))) {
                        throw new RuntimeException('Staged recovery modified');
                    }
                    $result = $this->validate($path);
                    break;
                default:
                    throw new RuntimeException('Unsupported operation');
            }
            $this->mark($state, 'Completed');
        } catch (Throwable $failure) {
            if ($action === 'create' && is_dir($this->root.'/input-'.$id)) {
                $this->clearInputs($id);
            }
            $this->mark($state, $action === 'create' && (isset($vault->rows()[$id]) || file_exists($vault->path($id).'.part')) ? 'Quarantined' : 'Failed');
            throw $failure;
        }

        return $result;
    }
}
