<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;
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
        if (realpath(storage_path()) === storage_path() && ! file_exists(storage_path('app'))) {
            mkdir(storage_path('app'), 0700);
        }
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
            'history' => config('backup.history'), 'heartbeat' => null, 'lastDaily' => null, 'hour' => 0, 'early' => 70];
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
        $db = DB::connection();
        $sqlite = $db->getDriverName() === 'sqlite' ? realpath($db->getDatabaseName()) : false;
        $walk = function (string $dir, string $name) use (&$walk, &$files, $sqlite): void {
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
                    || ($sqlite && in_array($item->getPathname(), [$sqlite, $sqlite.'-wal', $sqlite.'-shm', $sqlite.'-journal'], true))) {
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

    private function drill()
    {
        $name = config('backup.drill_connection');
        if (! $name || $name === DB::getDefaultConnection()) {
            throw new RuntimeException('Separate SQL drill connection required');
        }
        $target = DB::connection($name);
        $pdo = $target->getPdo();
        if (! preg_match('/^nexvary_drill_[a-z0-9_]+$/D', $target->getDatabaseName())
            || $target->getDatabaseName() === DB::connection()->getDatabaseName()
            || $pdo->query('SELECT DATABASE()')->fetchColumn() !== $target->getDatabaseName()
            || $pdo->query('SHOW TABLES')->fetchColumn()
            || $pdo->query('SELECT COUNT(*) FROM information_schema.routines WHERE routine_schema=DATABASE()')->fetchColumn()
            || $pdo->query('SELECT COUNT(*) FROM information_schema.events WHERE event_schema=DATABASE()')->fetchColumn()) {
            throw new RuntimeException('Require an empty isolated drill schema');
        }

        return $target;
    }

    private function rehearseDatabase(string $file, array $record): void
    {
        $target = $this->drill();
        $config = $target->getConfig();
        if (! config('backup.ephemeral_drill')) {
            (new BackupDatabase($config))->rehearse($file, $record, $target->getPdo());

            return;
        }
        $prefix = 'nexvary_drill_'.$this->site.'_';
        $socket = $config['unix_socket'] ?? '';
        if (! str_starts_with($target->getDatabaseName(), $prefix)
            || ! $socket || realpath($socket) !== $socket || filetype($socket) !== 'socket'
            || ! empty($config['url']) || ! empty($config['read']) || ! empty($config['write'])
            || $config['driver'] !== $record['driver'] || $target->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION) !== $record['server']) {
            throw new RuntimeException('Require a site-specific isolated local drill server');
        }
        $name = $prefix.bin2hex(random_bytes(16));
        $control = $target->getPdo();
        $control->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
        $config['database'] = $name;
        unset($config['name']);
        // Never recycle a previous name or drop a failed or uncertain import.
        $trial = DB::build($config);
        try {
            $pdo = $trial->getPdo();
            (new BackupDatabase($config))->rehearse($file, $record, $pdo);
            if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== $name
                || $control->query('SELECT DATABASE()')->fetchColumn() !== $target->getDatabaseName()) {
                throw new RuntimeException('Drill identity changed');
            }
            $control->query("DROP DATABASE `$name`");
        } finally {
            DB::purge($trial->getName());
        }
    }

    public function reviewRequired(): bool
    {
        if ($this->vault()->reviewRequired()) {
            return true;
        }
        $count = 0;
        foreach (new \FilesystemIterator($this->root) as $item) {
            if (preg_match('/^(?:input-|trial-|quarantine|recovery-)|\.tar\.gz/i', $item->getFilename()) && ++$count >= 4) {
                return true;
            }
        }

        return false;
    }

    private function create(BackupManager $vault, array &$state, bool $deferRetention): void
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
                || ($limits['used'] !== null && $limits['critical'] <= $limits['used'] + count($files) + 20)) {
                throw new RuntimeException('Insufficient backup headroom');
            }
            $connection = DB::connection();
            if ($connection->getDriverName() !== 'sqlite') {
                $this->drill();
            }
            $database = (new BackupDatabase($connection->getConfig()))->export($connection->getPdo(), $scratch.'/db');
            $peak = 2 * $bytes + 3 * $database['bytes'] + 33554432;
            if (disk_free_space($scratch) < $peak || (is_numeric($limits['disk_bytes'] ?? null)
                && min((int) ($limits['disk_limit'] ?? PHP_INT_MAX), (int) config('backup.max_bytes')) <= $limits['disk_bytes'] + $peak)) {
                throw new RuntimeException('Insufficient database recovery headroom');
            }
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
        $vault->resumeTrial($id, $trial);
        $row = $vault->rows()[$id];
        $files = BackupManager::inventory($trial);
        if (! hash_equals($row['inventory'], hash('sha256', json_encode($files, JSON_THROW_ON_ERROR)))) {
            throw new RuntimeException('Interrupted trial requires review');
        }
        $manifest = $this->validate($trial);
        if ($manifest['database']['driver'] !== 'sqlite') {
            $this->rehearseDatabase($trial.'/db', $manifest['database']);
        }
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
        if (! $deferRetention) {
            $vault->cleanup(true, $state['keep'], $state['history']);
        }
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

    public function run(string $action, ?string $id = null, int $actor = 0, array $options = [], mixed $installationLock = null): array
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
        $lockFile = $updates.($this->site === 'main' ? '/install.lock' : '/.lock');
        if ($installationLock === null) {
            $install = $this->lock($lockFile);
        } elseif (! is_resource($installationLock) || is_link($lockFile)
            || fstat($installationLock)['dev'] !== stat($lockFile)['dev']
            || fstat($installationLock)['ino'] !== fileinode($lockFile)
            || ! flock($installationLock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Invalid installation lock');
        }
        if (is_link($updates.'/operation') || is_file($updates.'/operation') || app()->isDownForMaintenance()) {
            throw new RuntimeException('Installation recovery in progress');
        }
        $vault = $this->vault();
        $pending = isset($state['job']) && ! in_array($state['job']['status'], ['Completed', 'Failed', 'Cancelled'], true);
        if (in_array($action, ['cancel', 'resume-create'], true)) {
            if (! $pending || $state['job']['action'] !== 'create'
                || ! hash_equals($state['job']['op'], $options['op'] ?? '')
                || $state['job']['status'] === 'Quarantined') {
                throw new RuntimeException('Refresh the pending backup');
            }
            if ($action === 'cancel') {
                if ($state['job']['status'] !== 'Pending') {
                    throw new RuntimeException('Only queued backups can be cancelled');
                }
                $state['job']['cancelledBy'] = $actor;
                $this->mark($state, 'Cancelled');

                return [];
            }
            $state['job']['resumedBy'] = $actor;
            if ($options['defer'] ?? false) {
                $this->mark($state, $state['job']['status'] === 'Pending' ? 'Scheduled' : $state['job']['status']);

                return [];
            }
            $action = 'resume';
        }
        if ($action === 'tick') {
            $clock = now('UTC');
            $previous = $state['heartbeat'];
            $state['heartbeat'] = $clock->getTimestamp();
            if ($previous && $state['heartbeat'] - $previous > 900) {
                BackupAlert::sendOnce('scheduler-stale');
            }
            $this->save($state);
            if (! $pending && (! $state['daily'] || $clock->hour < $state['hour'] || $state['lastDaily'] >= $clock->toDateString())) {
                return [];
            }
            $action = $pending ? 'resume' : 'create';
        }
        if ($action === 'resume') {
            if (! $pending) {
                return [];
            }
            $action = $state['job']['action'];
            if (($state['job']['ownerRequest'] ?? false) && in_array($state['job']['status'], ['Pending', 'Scheduled'], true)) {
                $owner = User::query()->find($state['job']['actor']);
                $abilities = config('backup.abilities', []);
                if (! $owner?->is_admin || $owner->role !== 'owner' || ! $owner->hasVerifiedEmail()
                    || ! in_array('view', $abilities, true) || ! in_array($action, $abilities, true)
                    || ($this->site === 'me' && ! $owner->can('personal-owner'))) {
                    $this->mark($state, 'Cancelled');
                    throw new RuntimeException('Owner permission revoked');
                }
            }
            $id = $state['job']['id'];
            if ($state['job']['status'] === 'Quarantined') {
                throw new RuntimeException('Manual recovery review required');
            }
            if (! in_array($state['job']['status'], ['Pending', 'Scheduled'], true)) {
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
                'site' => $this->site, 'actor' => $actor, 'id' => $id, 'ownerRequest' => $options['ownerRequest'] ?? false];
            $this->mark($state, 'Pending');
            if ($action === 'queue' || (($options['defer'] ?? false) && in_array($action, ['verify', 'restore'], true))) {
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
            if (in_array($action, ['create', 'restore', 'export'], true) && $this->reviewRequired()
                && ! ($action === 'restore' && isset($state['staged'][$id]))
                && ! ($action === 'create' && $state['job']['status'] === 'Running' && is_dir($this->root.'/input-'.$id))) {
                BackupAlert::sendOnce('recovery-review-required');
                throw new RuntimeException('Recovery storage needs inspection');
            }
            switch ($action) {
                case 'create':
                    $this->create($vault, $state, $installationLock !== null);
                    if ($installationLock !== null) {
                        $result['id'] = $id;
                    } else {
                        $state['lastDaily'] = max($state['lastDaily'], now('UTC')->toDateString());
                    }
                    break;
                case 'retire-attempt':
                    if ($installationLock === null || isset($state['staged'][$id])) {
                        throw new RuntimeException('Installer recovery required');
                    }
                    $vault->retireAttempt($id, 'VERIFIED');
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
                    if (isset($state['staged'][$id])) {
                        throw new RuntimeException('Finish recovery before changing protection');
                    }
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
                    $hour = (int) ($options['hour'] ?? $state['hour']);
                    $early = (int) ($options['early'] ?? $state['early']);
                    if ($hour < 0 || $hour > 23 || $early < 50 || $early > 70) {
                        throw new RuntimeException('Invalid schedule or alert setting');
                    }
                    $state['hour'] = $hour;
                    $state['early'] = $early;
                    $state['keep'] = (int) $options['keep'];
                    $state['history'] = (int) $options['history'];
                    $state['daily'] = (bool) ($options['daily'] ?? false);
                    break;
                case 'export':
                    $vault->checkReceipt($id);
                    BackupTransfer::export($vault, $id, $this->root.'/'.$id.'.tar.gz');
                    break;
                case 'close-stage':
                    if (! isset($state['staged'][$id])) {
                        throw new RuntimeException('Unregistered recovery workspace');
                    }
                    $vault->checkReceipt($id);
                    $path = $this->root.'/recovery-'.$id;
                    $files = BackupManager::inventory($path);
                    if (! hash_equals($vault->rows()[$id]['inventory'], hash('sha256', json_encode($files, JSON_THROW_ON_ERROR)))) {
                        throw new RuntimeException('Staged data changed, retain for review');
                    }
                    foreach (array_reverse($files, true) as $name => $digest) {
                        $member = $path.'/'.$name;
                        if (is_link($member) || ($digest === null ? ! rmdir($member) : ! unlink($member))) {
                            throw new RuntimeException('Workspace retirement interrupted');
                        }
                    }
                    rmdir($path);
                    $vault->protect($id, $state['staged'][$id]);
                    unset($state['staged'][$id]);
                    break;
                case 'restore':
                    $path = $this->root.'/recovery-'.$id;
                    $vault->checkReceipt($id);
                    if (! isset($state['staged'][$id])) {
                        if (file_exists($path) || is_link($path)) {
                            throw new RuntimeException('Unregistered workspace');
                        }
                        $state['staged'][$id] = $vault->rows()[$id]['protected'];
                        $this->save($state);
                        $vault->protect($id, true);
                    }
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
