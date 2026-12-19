<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use RuntimeException;
use Throwable;
use ZipArchive;

/** Native file transaction: never overlays database, environment or uploads. */
final class CpanelReleaseInstaller
{
    public const FORMAT = 'nexvary-cpanel-v2';

    public function __construct(
        private readonly string $appRoot,
        private readonly string $webRoot,
        private readonly string $workRoot,
        private readonly Closure $healthCheck,
        private readonly ?string $backupKey = null,
        private readonly array $limits = [],
        private readonly ?FullBackup $full = null,
    ) {}

    public function install(string $archive, array $release): array
    {
        return $this->locked(function ($handle) use ($archive, $release): array {
            $this->requireClearWorkspace();
            $id = bin2hex(random_bytes(12));
            $job = $this->workRoot.'/'.$id;
            $vault = $this->vault();
            if ($vault) {
                $active = array_filter($vault->rows(), static fn ($row) => $row['status'] !== 'RESTORED');
                if ($active && (array_key_last($active) !== ($this->latest()['id'] ?? null)
                    || end($active)['target'] !== $this->version() || end($active)['status'] !== 'VERIFIED')) {
                    throw new RuntimeException('Resolve interrupted recovery chain first.');
                }
            }
            if (! mkdir($job, 0700)) {
                throw new RuntimeException('Job creation failed.');
            }
            $stage = $this->workRoot.'/stage-'.$id;
            if (! mkdir($stage, 0700)) {
                rmdir($job);
                throw new RuntimeException('Stage creation failed.');
            }
            try {
                $manifest = $this->stage($archive, $stage, $release);
                $targets = [];
                foreach ($manifest['entries'] as $name => $hash) {
                    $target = $this->target($name);
                    if (isset($targets[$target]) && $targets[$target]['hash'] !== $hash) {
                        throw new RuntimeException('Conflicting split-root payload.');
                    }
                    $targets[$target] = ['source' => $stage.'/'.$name, 'hash' => $hash];
                }
                if (! is_file($stage.'/nexvary_app/vendor/autoload.php')) {
                    throw new RuntimeException('Complete production vendor is required.');
                }
            } catch (Throwable $error) {
                if (isset($manifest) && class_exists(BackupManager::class)) {
                    $this->clearStage($stage, $manifest['entries']);
                } elseif (scandir($stage) === ['.', '..']) {
                    rmdir($stage);
                }
                rmdir($job);
                throw $error;
            }
            if ($this->full) {
                try {
                    $snapshot = $this->full->run('create', installationLock: $handle);
                } catch (Throwable $failure) {
                    $this->clearStage($stage, $manifest['entries']);
                    rmdir($job);
                    throw $failure;
                }
            }
            $marker = $this->appRoot.'/NEXVARY-RELEASE.json';
            $this->json($job.'/new-marker.json', ['version' => $manifest['version'], 'commit' => $manifest['commit'], 'format' => self::FORMAT]);
            $targets[$marker] = ['source' => $job.'/new-marker.json', 'hash' => hash_file('sha256', $job.'/new-marker.json')];
            $required = array_sum(array_map(static fn ($item) => filesize($item['source']), $targets));
            $free = disk_free_space($this->workRoot);
            if ($free !== false && $free < $required + 32 * 1024 * 1024) {
                throw new RuntimeException('Insufficient free space for a protected update.');
            }
            $ledger = [];
            foreach ($targets as $target => $item) {
                if (str_starts_with($target, $this->appRoot.'/vendor/')) {
                    continue;
                }
                $relative = str_starts_with($target, $this->appRoot.'/')
                    ? 'app/'.substr($target, strlen($this->appRoot) + 1)
                    : 'web/'.substr($target, strlen($this->webRoot) + 1);
                $exists = is_file($target);
                if ($exists) {
                    $this->copy($target, $job.'/backup/'.$relative);
                }
                $ledger[] = ['target' => $target, 'backup' => $relative, 'existed' => $exists];
            }
            $this->json($job.'/ledger.json', $ledger);
            $previous = $this->latest();
            if ($vault) {
                $this->json($job.'/parent.json', $previous);
                $this->json($job.'/installed-vendor.json', BackupManager::inventory($stage.'/nexvary_app/vendor'));
                $inventory = $vault->create($id, $job, $this->version(), $manifest['version'], $this->appRoot.'/vendor');
                $trial = $this->workRoot.'/verify-'.$id;
                $vault->verify($id, $trial);
                $this->discard($trial, $inventory);
            }
            $this->maintenance(true);
            $moved = false;
            try {
                if (! rename($this->appRoot.'/vendor', $job.'/old-vendor')) {
                    throw new RuntimeException('Cannot back up vendor.');
                }
                $moved = true;
                if (! rename($stage.'/nexvary_app/vendor', $this->appRoot.'/vendor')) {
                    throw new RuntimeException('Cannot install complete vendor.');
                }
                foreach ($targets as $target => $item) {
                    if (! str_starts_with($target, $this->appRoot.'/vendor/')) {
                        $this->copy($item['source'], $target);
                    }
                    if (str_ends_with($target, '.php') && function_exists('opcache_invalidate')) {
                        opcache_invalidate($target, true);
                    }
                    if (! is_file($target) || ! hash_equals($item['hash'], hash_file('sha256', $target))) {
                        throw new RuntimeException('Installed file verification failed.');
                    }
                }
                $this->clearCompiled();
                ($this->healthCheck)();
                $this->json($this->workRoot.'/last-backup.json', ['id' => $id, 'version' => $manifest['version']]);
                if ($vault) {
                    $vault->activate($id);
                }
                $this->maintenance(false);

                $cleanup = 'complete';
                try {
                    if ($vault || class_exists(BackupManager::class)) {
                        $this->clearStage($stage, $manifest['entries']);
                    }
                    if ($this->full) {
                        $plan = $this->full->run('preview', installationLock: $handle);
                        if ($plan['ids']) {
                            $this->full->run('cleanup', options: ['digest' => $plan['digest']], installationLock: $handle);
                        }
                    }
                    if ($vault) {
                        $this->discard($job, $inventory);
                        $vault->cleanup(true, $this->limits['keep'] ?? 2, $this->limits['history'] ?? 0);
                    }
                } catch (Throwable) {
                    $cleanup = 'inspection-required';
                }

                return ['cleanup' => $cleanup, 'installed_version' => $manifest['version'], 'backup_id' => $id, 'verified_files' => count($targets)];
            } catch (Throwable $failure) {
                if ($moved) {
                    try {
                        $rejected = $this->restore($job, $ledger);
                        ($this->healthCheck)();
                        $this->json($this->workRoot.'/last-backup.json', $previous);
                        $this->maintenance(false);
                    } catch (Throwable $rollbackFailure) {
                        throw new RuntimeException('Update and recovery failed; maintenance retained. Use the protected backup.', 0, $rollbackFailure);
                    }
                    try {
                        if ($vault) {
                            $this->releaseWorkspace($job, $inventory, $rejected);
                            $this->clearStage($stage, $manifest['entries']);
                            $vault->retireAttempt($id, 'PENDING');
                            $this->full?->run('retire-attempt', $snapshot['id'], installationLock: $handle);
                        }
                    } catch (Throwable $cleanupFailure) {
                        throw new RuntimeException('Update failed; the previous version was restored. Inspect recovery files before retrying.', 0, $cleanupFailure);
                    }
                } else {
                    $this->maintenance(false);
                }
                throw new RuntimeException('Update failed; the previous version was restored.', 0, $failure);
            }
        });
    }

    public function rollback(): array
    {
        return $this->locked(function (): array {
            $this->requireClearWorkspace();
            $record = $this->latest();
            if (! preg_match('/^[a-f0-9]{24}$/D', $record['id'] ?? '')) {
                throw new RuntimeException('No verified rollback is available.');
            }
            $job = $this->workRoot.'/'.$record['id'];
            $vault = $this->vault();
            $managed = $vault && isset($vault->rows()[$record['id']]);
            if ($managed) {
                $row = $vault->rows()[$record['id']];
                if ($row['target'] !== $this->version() || ! $row['eligible']) {
                    throw new RuntimeException('Rollback does not match installed version');
                }
                $job = $this->workRoot.'/restore-'.bin2hex(random_bytes(12));
                $vault->verify($record['id'], $job);
                $inventory = BackupManager::inventory($job);
            }
            if (realpath($job) !== $job || is_link($job.'/ledger.json') || realpath($job.'/old-vendor') !== $job.'/old-vendor') {
                throw new RuntimeException('Unsafe recovery job');
            }
            $ledger = json_decode((string) file_get_contents($job.'/ledger.json'), true, flags: JSON_THROW_ON_ERROR);
            // The backup is server-generated; revalidate every target before touching it.
            foreach ($ledger as $entry) {
                $this->assertInsideRoots($entry['target']);
                $backup = $entry['backup'];
                $target = $entry['target'];
                $source = $job.'/backup/'.$backup;
                if ($entry['existed'] && (! is_file($source) || realpath($source) !== $source)) {
                    throw new RuntimeException('Missing original file');
                }
                if ($target !== $this->appRoot.'/NEXVARY-RELEASE.json') {
                    $member = str_starts_with($backup, 'app/') ? 'nexvary_app/'.substr($backup, 4) : 'public_html/'.substr($backup, 4);
                    if ($this->target($member) !== $target || str_starts_with($target, $this->appRoot.'/vendor/')) {
                        throw new RuntimeException('Invalid ledger target');
                    }
                } elseif ($backup !== 'app/NEXVARY-RELEASE.json') {
                    throw new RuntimeException('Invalid marker');
                }
                if (! preg_match('~^(app|web)/[A-Za-z0-9_./-]+$~D', $entry['backup']) || str_contains($entry['backup'], '..')) {
                    throw new RuntimeException('Invalid recovery ledger.');
                }
            }
            $this->maintenance(true);
            try {
                $rejected = $this->restore($job, $ledger);
                ($this->healthCheck)();
                if ($managed) {
                    $vault->consumed($record['id']);
                }
                $parent = $managed ? json_decode(file_get_contents($job.'/parent.json'), true, flags: JSON_THROW_ON_ERROR) : [];
                if ($parent && (isset($vault->rows()[$parent['id']]) || is_file($this->workRoot.'/'.$parent['id'].'/ledger.json'))) {
                    $this->json($this->workRoot.'/last-backup.json', $parent);
                } else {
                    unlink($this->workRoot.'/last-backup.json');
                }
                $this->maintenance(false);
            } catch (Throwable $failure) {
                throw new RuntimeException('Recovery incomplete; maintenance retained for inspection.', 0, $failure);
            }

            if ($managed) {
                $this->releaseWorkspace($job, $inventory, $rejected);
            }

            return ['installed_version' => $this->version(), 'rolled_back' => true];
        });
    }

    private function requireClearWorkspace(): void
    {
        $pending = 0;
        foreach (new \FilesystemIterator($this->workRoot) as $entry) {
            $name = $entry->getFilename();
            if (preg_match('/^(?:restore-|stage-|verify-|quarantine|last-backup\.json\.tmp-)/i', $name)
                || (preg_match('/^[0-9a-f]{24}$/D', $name) && (! is_file($entry->getPathname().'/ledger.json')
                    || is_file($entry->getPathname().'/installed-vendor.json')))) {
                if (++$pending >= 2) {
                    throw new RuntimeException('Recovery storage needs inspection');
                }
            }
        }
    }

    public function latest(): array
    {
        $path = $this->workRoot.'/last-backup.json';

        return is_file($path) ? json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : [];
    }

    public function version(): string
    {
        $path = $this->appRoot.'/NEXVARY-RELEASE.json';

        return is_file($path) ? (json_decode((string) file_get_contents($path), true)['version'] ?? '0.1.0-dev') : '0.1.0-dev';
    }

    private function vault(): ?BackupManager
    {
        return $this->backupKey === null ? null : new BackupManager($this->workRoot.'/vault-v1', 'main', $this->backupKey);
    }

    public function backups(string $action, ?string $id = null): array
    {
        return $this->locked(function () use ($action, $id): array {
            $vault = $this->vault() ?? throw new RuntimeException('Vault unavailable');
            if ($action === 'preview' || $action === 'cleanup') {
                if (array_key_last($vault->rows()) !== ($this->latest()['id'] ?? null)) {
                    throw new RuntimeException('Inspect rollback chain before cleanup');
                }

                return $vault->cleanup($action === 'cleanup', $this->limits['keep'] ?? 2, $this->limits['history'] ?? 0);
            }
            if ($action === 'verify') {
                foreach ($id === null ? array_keys($vault->rows()) : [$id] as $key) {
                    $vault->inspect($key);
                }
            } elseif (in_array($action, ['protect', 'unprotect'], true)) {
                $vault->protect($id, $action === 'protect');
            }

            return $vault->rows();
        });
    }

    private function discard(string $root, array $inventory): void
    {
        if (BackupManager::inventory($root) !== $inventory) {
            throw new RuntimeException('Recovery tree changed');
        }
        foreach (array_reverse($inventory, true) as $name => $hash) {
            $file = $root.'/'.$name;
            if (is_link($file) || ($hash === null ? ! rmdir($file) : ! unlink($file))) {
                throw new RuntimeException('Retained recovery data');
            }
        }
        rmdir($root);
    }

    private function clearStage(string $stage, array $entries): void
    {
        $files = BackupManager::inventory($stage);
        foreach ($files as $name => $hash) {
            if ($hash !== null && ($entries[$name] ?? '') !== $hash) {
                throw new RuntimeException('Unrecognized staging file');
            }
        }
        $this->discard($stage, $files);
    }

    private function locked(Closure $operation): array
    {
        if (is_link($this->workRoot) || is_link($this->workRoot.'/install.lock')
            || str_starts_with($this->workRoot.'/', $this->webRoot.'/')) {
            throw new RuntimeException('Unsafe update directory');
        }
        if (realpath(dirname($this->workRoot)) !== dirname($this->workRoot) || realpath($this->appRoot) !== $this->appRoot
            || realpath($this->webRoot) !== $this->webRoot) {
            throw new RuntimeException('Noncanonical installation roots');
        }
        $this->directory($this->workRoot);
        if (realpath($this->workRoot) !== $this->workRoot) {
            throw new RuntimeException('Noncanonical update directory');
        }
        $handle = fopen($this->workRoot.'/install.lock', 'c');
        if (! $handle || ! flock($handle, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Another update or rollback is running.');
        }
        try {
            if (! is_dir($this->appRoot) || ! is_dir($this->webRoot) || ! is_writable($this->appRoot) || ! is_writable($this->webRoot)) {
                throw new RuntimeException('Application/public roots are not writable.');
            }
            if (is_file($this->appRoot.'/storage/framework/down')) {
                throw new RuntimeException('An existing maintenance session must finish first.');
            }

            return $operation($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function stage(string $archive, string $stage, array $release): array
    {
        if (! hash_equals($release['sha256'], hash_file('sha256', $archive))) {
            throw new RuntimeException('Archive checksum mismatch.');
        }
        $zip = new ZipArchive;
        if ($zip->open($archive) !== true) {
            throw new RuntimeException('Invalid ZIP.');
        }
        $owned = [];
        try {
            $raw = $zip->getFromName('NEXVARY-UPDATE.json');
            if (! is_string($raw) || strlen($raw) > 4 * 1024 * 1024) {
                throw new RuntimeException('Missing v2 package manifest.');
            }
            $m = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
            if (($m['format'] ?? '') !== self::FORMAT || ($m['project'] ?? '') !== 'nexvary/NEXVARY-Web-Platform'
                || ($m['version'] ?? '') !== $release['available_version'] || ($m['commit'] ?? '') !== $release['commit']
                || ($m['migrations'] ?? true) !== false || ! is_array($m['entries'] ?? null) || count($m['entries']) > 20000) {
                throw new RuntimeException('Incompatible release manifest.');
            }
            if ($zip->numFiles > 20001) {
                throw new RuntimeException('Excess update members');
            }
            $names = [];
            $unpacked = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                if ($entry['name'] === '' || strlen($entry['name']) > 1024 || substr_count($entry['name'], '/') > 64) {
                    throw new RuntimeException('Excessive update path depth');
                }
                $unpacked += $entry['size'];
                for ($name = $entry['name']; $name !== '.' && $name !== '/'; $name = dirname($name)) {
                    $names[$name] = true;
                }
            }
            $vendor = $this->backupKey !== null ? BackupManager::inventory($this->appRoot.'/vendor') : [];
            $vendorBytes = 0;
            foreach ($vendor as $name => $hash) {
                if ($hash !== null) {
                    $vendorBytes += filesize($this->appRoot.'/vendor/'.$name);
                }
            }
            $peak = count($names) * 3 + count($vendor) + 32;
            $needed = 4 * $unpacked + 2 * $vendorBytes + 33554432;
            $free = disk_free_space($this->workRoot);
            if ($free === false || $free < $needed || $unpacked > 540016640) {
                throw new RuntimeException('Insufficient update and recovery headroom.');
            }
            $accountBytes = $this->limits['disk_bytes'] ?? null;
            if ($accountBytes !== null && (! is_numeric($accountBytes) || $accountBytes < 0
                || $accountBytes + $needed >= ($this->limits['gb'] ?? 25) * 1000000000)) {
                throw new RuntimeException('Account backup disk threshold at risk');
            }
            $used = $this->limits['used'] ?? null;
            if ($used !== null && (! is_numeric($used) || $used < 0 || $used + $peak >= min(
                $this->limits['critical'] ?? 185000, $this->limits['limit'] ?? 200000, $this->limits['account'] ?? 300000
            ))) {
                throw new RuntimeException('Update peak exceeds inode safety threshold.');
            }
            $seen = [];
            $bytes = 0;
            $markers = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if ($name === 'NEXVARY-UPDATE.json') {
                    if (++$markers !== 1) {
                        throw new RuntimeException('Duplicate package manifest.');
                    }

                    continue;
                }
                if (isset($seen[$name])) {
                    throw new RuntimeException('Duplicate ZIP entry.');
                }
                $seen[$name] = true;
                $this->target($name);
                $hash = $m['entries'][$name] ?? '';
                $stat = $zip->statIndex($i);
                $zip->getExternalAttributesIndex($i, $opsys, $attributes);
                $bytes += $stat['size'];
                if (! preg_match('/^[a-f0-9]{64}$/D', $hash) || (($attributes >> 16) & 0170000) === 0120000
                    || $stat['size'] > 50 * 1024 * 1024 || $bytes > 512 * 1024 * 1024) {
                    throw new RuntimeException('Unsafe or oversized archive entry.');
                }
                $destination = $stage.'/'.$name;
                $parent = $stage;
                foreach (explode('/', dirname($name)) as $part) {
                    $parent .= '/'.$part;
                    if (! isset($owned[$parent])) {
                        if (! mkdir($parent, 0755)) {
                            throw new RuntimeException('Cannot create staging directory');
                        }
                        $owned[$parent] = fileinode($parent);
                    }
                }
                $source = $zip->getStream($name);
                if (! $source || ! ($out = fopen($destination, 'xb'))) {
                    throw new RuntimeException('Cannot stage entry.');
                }
                $owned[$destination] = fstat($out)['ino'];
                try {
                    stream_copy_to_stream($source, $out, $stat['size'] + 1);
                } finally {
                    fclose($source);
                    fclose($out);
                }
                if (! hash_equals($hash, hash_file('sha256', $destination))) {
                    throw new RuntimeException('Payload hash mismatch.');
                }
            }
            if (count($seen) !== count($m['entries'])) {
                throw new RuntimeException('Missing payload entries.');
            }

            if (! isset($seen['nexvary_app/vendor/autoload.php'])) {
                throw new RuntimeException('Complete production vendor is required.');
            }

            return $m;
        } catch (Throwable $error) {
            foreach (array_reverse($owned, true) as $path => $inode) {
                clearstatcache(true, $path);
                if (! $inode || realpath($path) !== $path || fileinode($path) !== $inode) {
                    continue;
                }
                if (is_dir($path)) {
                    if (scandir($path) === ['.', '..']) {
                        rmdir($path);
                    }
                } elseif (is_file($path)) {
                    unlink($path);
                }
            }
            throw $error;
        } finally {
            $zip->close();
        }
    }

    private function target(string $name): string
    {
        if (str_contains($name, '\\') || str_contains($name, "\0") || in_array('..', explode('/', $name), true)
            || in_array('.', explode('/', $name), true)
            || ! preg_match('~^(nexvary_app/(app|bootstrap|config|lang|resources|routes|vendor)/[A-Za-z0-9_./-]+|nexvary_app/(artisan|composer.json|composer.lock)|nexvary_app/public/build/[A-Za-z0-9_./-]+|public_html/(assets/|build/)[A-Za-z0-9_./-]+|public_html/(favicon.ico|apple-touch-icon.png|site.webmanifest|\.htaccess))$~D', $name)
            || str_starts_with($name, 'nexvary_app/bootstrap/cache/')) {
            throw new RuntimeException('Protected or unsafe update path.');
        }
        $target = str_starts_with($name, 'nexvary_app/') ? $this->appRoot.'/'.substr($name, 12) : $this->webRoot.'/'.substr($name, 12);
        $this->assertInsideRoots($target);

        return $target;
    }

    private function assertInsideRoots(string $path): void
    {
        $root = str_starts_with($path, $this->appRoot.'/') ? $this->appRoot : $this->webRoot;
        if (! str_starts_with($path, $root.'/') || str_contains($path, '/../')) {
            throw new RuntimeException('Invalid target root.');
        }
        for ($p = $path; $p !== $root; $p = dirname($p)) {
            if (is_link($p)) {
                throw new RuntimeException('Symlink target refused.');
            }
        }
    }

    private function releaseWorkspace(string $job, array $inventory, ?string $rejected): void
    {
        // Older deltas have no authenticated record of the displaced vendor tree.
        if (! isset($inventory['installed-vendor.json'])
            || hash_file('sha256', $job.'/installed-vendor.json') !== $inventory['installed-vendor.json']) {
            return;
        }
        $files = array_filter($inventory, static fn ($name) => $name !== 'old-vendor'
            && ! str_starts_with($name, 'old-vendor/'), ARRAY_FILTER_USE_KEY);
        if ($rejected !== null) {
            $files[$rejected] = null;
            foreach (json_decode(file_get_contents($job.'/installed-vendor.json'), true, flags: JSON_THROW_ON_ERROR) as $path => $hash) {
                $files[$rejected.'/'.$path] = $hash;
            }
        }
        ksort($files);
        if (BackupManager::inventory($job) === $files) {
            $this->discard($job, $files);
        }
    }

    private function restore(string $job, array $ledger): ?string
    {
        $rejected = null;
        if (is_dir($this->appRoot.'/vendor')) {
            $rejected = 'rejected-vendor-'.bin2hex(random_bytes(4));
            if (! rename($this->appRoot.'/vendor', $job.'/'.$rejected)) {
                throw new RuntimeException('Cannot preserve rejected vendor.');
            }
        }
        if (! rename($job.'/old-vendor', $this->appRoot.'/vendor')) {
            throw new RuntimeException('Vendor recovery failed.');
        }
        foreach ($ledger as $item) {
            if ($item['existed']) {
                $this->copy($job.'/backup/'.$item['backup'], $item['target']);
            } elseif (is_file($item['target'])) {
                unlink($item['target']);
            }
        }
        $this->clearCompiled();

        return $rejected;
    }

    private function maintenance(bool $enabled): void
    {
        $path = $this->appRoot.'/storage/framework/down';
        if ($enabled) {
            $this->json($path, ['time' => time(), 'retry' => 30, 'refresh' => 30, 'status' => 503, 'template' => null]);
        } elseif (is_file($path) && ! unlink($path)) {
            throw new RuntimeException('Cannot leave maintenance.');
        }
    }

    private function clearCompiled(): void
    {
        foreach (array_merge(glob($this->appRoot.'/bootstrap/cache/*.php') ?: [], glob($this->appRoot.'/storage/framework/views/*.php') ?: []) as $path) {
            if (is_link($path) || ! unlink($path)) {
                throw new RuntimeException('Cannot clear compiled cache.');
            }
        }
    }

    private function directory(string $path): void
    {
        if (! is_dir($path) && ! mkdir($path, 0755, true) && ! is_dir($path)) {
            throw new RuntimeException('Cannot create directory.');
        }
        if ($path === $this->workRoot) {
            chmod($path, 0700);
        }
    }

    private function copy(string $source, string $destination): void
    {
        $this->directory(dirname($destination));
        $temp = $destination.'.updating-'.bin2hex(random_bytes(4));
        $this->replace($temp, $destination, $source, null);
        chmod($destination, 0644);
        if (str_ends_with($destination, '.php') && function_exists('opcache_invalidate')) {
            opcache_invalidate($destination, true);
        }
    }

    private function json(string $path, array $data): void
    {
        $this->directory(dirname($path));
        $temp = $path.'.tmp-'.bin2hex(random_bytes(4));
        $this->replace($temp, $path, null, json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function replace(string $temp, string $path, ?string $source, ?string $json): void
    {
        $out = fopen($temp, 'xb');
        if (! $out) {
            throw new RuntimeException('Cannot create replacement');
        }
        $inode = fstat($out)['ino'];
        try {
            if (! chmod($temp, 0600)) {
                throw new RuntimeException('Cannot protect replacement');
            }
            if ($source !== null) {
                $input = fopen($source, 'rb');
                if (! $input || stream_copy_to_stream($input, $out) !== fstat($input)['size']) {
                    throw new RuntimeException('Incomplete replacement');
                }
                fclose($input);
            } elseif (fwrite($out, $json) !== strlen($json)) {
                throw new RuntimeException('Incomplete update state');
            }
            if (! fflush($out) || ! fclose($out) || ! rename($temp, $path)) {
                throw new RuntimeException('Atomic file replacement failed.');
            }
        } finally {
            if (is_resource($out)) {
                fclose($out);
            }
            clearstatcache(true, $temp);
            if (realpath($temp) === $temp && fileinode($temp) === $inode) {
                unlink($temp);
            }
        }
    }
}
