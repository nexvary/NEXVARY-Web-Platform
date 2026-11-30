<?php

declare(strict_types=1);

namespace App\MailCenter\Release;

use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

final class MailReleaseWorker
{
    private readonly string $root;

    public function __construct(
        private readonly ReleaseControl $control,
        private readonly MailReleaseChannel $channel,
        private readonly string $database,
    ) {
        $this->root = $control->root;
    }

    public function bootstrap(): void
    {
        $this->locked(function (): void {
            if (file_exists($this->root.'/current') || is_link($this->root.'/current')) {
                throw new RuntimeException('Mail Center has already been bootstrapped.');
            }
            $manifest = $this->channel->manifest();
            MailRelease::assertRuntime($manifest);
            $release = $this->stage($manifest);
            $this->artisan($release, 'config:cache');
            $this->artisan($release, 'migrate', '--force');
            $this->artisan($release, 'mail-center:release-health');
            $this->activate($release);
            $this->save(['phase' => 'idle', 'history' => []]);
        });
    }

    public function tick(): void
    {
        $this->locked(function (): void {
            $transaction = ReleaseControl::read($this->root.'/control/transaction.json');
            if ($transaction !== []) {
                $this->recover($transaction);
            }

            $pending = $this->root.'/requests/pending.json';
            $claimed = $this->root.'/control/request.json';
            if (file_exists($claimed) || is_link($claimed)) {
                $stale = $this->control->state();
                if (in_array($stale['phase'] ?? '', ['checking', 'verifying', 'backing_up', 'migrating', 'verifying_health'], true)) {
                    $this->finish($stale, 'interrupted');
                }
                unlink($claimed);
            }
            if (! file_exists($pending) || ! rename($pending, $claimed)) {
                return;
            }

            $state = $this->control->state();
            try {
                $request = ReleaseControl::read($claimed);
                $action = $request['action'] ?? '';
                $state['action'] = is_string($action) ? $action : '';
                match ($action) {
                    'check' => $this->check($state),
                    'install' => $this->install($state, $request),
                    'rollback' => $this->rollback($state, $request),
                    'backup' => $this->backup($state),
                    default => throw new RuntimeException('Unknown release operation.'),
                };
                if (in_array($action, ['check', 'backup'], true)) {
                    $this->finish($state, 'success');
                }
            } catch (Throwable $failure) {
                error_log($failure->getMessage());
                $transaction = ReleaseControl::read($this->root.'/control/transaction.json');
                if ($transaction !== []) {
                    $this->recover($transaction);
                } else {
                    $this->finish($state, 'failed');
                }
            } finally {
                unlink($claimed);
            }

            try {
                $this->prune($this->control->state());
            } catch (Throwable $failure) {
                error_log('Mail Center retention: '.$failure->getMessage());
            }
        });
    }

    private function check(array &$state): void
    {
        unset($state['candidate']);
        $this->phase($state, 'checking');
        $manifest = $this->channel->manifest();
        $installed = $this->control->current();
        $newer = version_compare($manifest['version'], $installed['version'], '>');
        if ($newer) {
            MailRelease::assertCompatible($manifest, $installed);
        }
        $state['candidate'] = [
            'available_version' => $manifest['version'], 'update_available' => $newer,
            'notes' => $manifest['notes'], 'sha256' => $manifest['package_sha256'],
        ];
    }

    private function install(array &$state, array $request): void
    {
        $this->phase($state, 'verifying');
        $manifest = $this->channel->manifest();
        $installed = $this->control->current();
        MailRelease::assertCompatible($manifest, $installed);
        if ($manifest['version'] !== ($request['version'] ?? null)
            || $manifest['package_sha256'] !== ($request['sha256'] ?? null)) {
            throw new RuntimeException('Release changed after owner review.');
        }
        $previous = $this->active();
        $this->assertAppendOnlyMigrationFiles($previous, $manifest);
        $target = $this->stage($manifest);
        $this->withRuntime(function () use (&$state, $manifest, $previous, $target, $installed): void {
            $this->phase($state, 'backing_up');
            $backup = $this->snapshot();
            $requiresMigration = $manifest['migrations'] === 'additive';
            $this->beginTransaction($state, $previous, $backup);
            $this->artisan($target, 'config:cache');
            if ($requiresMigration) {
                $this->phase($state, 'migrating');
                $this->artisan($target, 'migrate', '--force');
            }
            $this->phase($state, 'verifying_health');
            $this->artisan($target, 'mail-center:release-health');
            $this->activate($target);
            $state['previous'] = $installed['schema'] === $manifest['schema'] ? $previous : null;
            unset($state['candidate']);
            $state['backup_at'] = gmdate(DATE_ATOM);
            $this->finish($state, 'success');
            $this->completeTransaction();
        });
    }

    private function rollback(array &$state, array $request): void
    {
        $previous = $state['previous'] ?? '';
        $installed = $this->control->current();
        if ($installed['version'] !== ($request['version'] ?? null)) {
            throw new RuntimeException('The installed release changed after approval.');
        }
        $marker = ReleaseControl::read($this->releasePath($previous).'/NEXVARY-MAIL-RELEASE.json');
        if (($marker['schema'] ?? null) !== $installed['schema']) {
            throw new RuntimeException('Previous release does not support the current SQLite schema.');
        }

        $this->withRuntime(function () use (&$state, $previous): void {
            $this->beginTransaction($state, $this->active());
            $this->phase($state, 'verifying_health');
            $this->artisan($previous, 'mail-center:release-health');
            $this->activate($previous);
            unset($state['previous'], $state['candidate']);
            $this->finish($state, 'success');
            $this->completeTransaction();
        });
    }

    private function backup(array &$state): void
    {
        $this->phase($state, 'backing_up');
        $this->withRuntime(fn () => $this->snapshot());
        $state['backup_at'] = gmdate(DATE_ATOM);
    }

    private function assertAppendOnlyMigrationFiles(string $release, array $manifest): void
    {
        $path = $this->releasePath($release);
        foreach (['database/migrations', 'app/MailCenter/Database/Migrations'] as $tree) {
            foreach (glob($path.'/'.$tree.'/*.php') ?: [] as $file) {
                $key = $tree.'/'.basename($file);
                if (($manifest['entries'][$key] ?? null) !== hash_file('sha256', $file)) {
                    throw new RuntimeException('Existing migration files must be preserved.');
                }
            }
        }
    }

    private function snapshot(): string
    {
        $path = $this->root.'/backups/'.bin2hex(random_bytes(16)).'.sqlite';
        $this->requireDisk((filesize($this->database) ?: 0) * 2 + 32 * 1024 * 1024);
        SqliteReleaseBackup::copy($this->database, $path);
        chmod($path, 0600);

        return basename($path);
    }

    private function stage(array $manifest): string
    {
        $this->requireDisk(780 * 1024 * 1024);
        $release = bin2hex(random_bytes(16));
        $directory = $this->releasePath($release);
        $archive = $this->root.'/control/package-'.$release.'.zip';
        try {
            $this->channel->download($archive);
            mkdir($directory, 0750);
            MailRelease::extract($archive, $directory, $manifest);
            mkdir($directory.'/bootstrap/cache', 0750);
            if (! symlink($this->root.'/shared/.env', $directory.'/.env')
                || ! symlink($this->root.'/shared/storage', $directory.'/storage')) {
                throw new RuntimeException('Cannot connect shared application data.');
            }
            ReleaseControl::write($directory.'/NEXVARY-MAIL-RELEASE.json', array_intersect_key($manifest, array_flip(['version', 'schema', 'commit'])));
        } finally {
            if (is_file($archive)) {
                unlink($archive);
            }
        }

        return $release;
    }

    private function artisan(string $release, string ...$arguments): void
    {
        $path = $this->releasePath($release);
        $process = new Process([PHP_BINARY, $path.'/artisan', ...$arguments, '--no-interaction'], $path);
        $process->setTimeout(60);
        if ($process->run() !== 0) {
            throw new RuntimeException('Release validation command failed: '.$arguments[0]);
        }
    }

    private function active(): string
    {
        $target = readlink($this->root.'/current');
        if (! is_string($target) || ! preg_match('~^releases/[a-f0-9]{32}$~D', $target)) {
            throw new RuntimeException('Active release pointer is invalid.');
        }

        return basename($target);
    }

    private function activate(string $release): void
    {
        if (! is_dir($this->releasePath($release))) {
            throw new RuntimeException('Release is unavailable.');
        }
        $temporary = $this->root.'/.current-'.bin2hex(random_bytes(16));
        if (! symlink('releases/'.$release, $temporary) || ! rename($temporary, $this->root.'/current')) {
            throw new RuntimeException('Cannot switch the active release.');
        }
        ReleaseControl::syncDirectory($this->root);
        clearstatcache(true);
    }

    private function releasePath(string $id): string
    {
        if (! preg_match('/^[a-f0-9]{32}$/D', $id)) {
            throw new RuntimeException('Release reference is invalid.');
        }

        return $this->root.'/releases/'.$id;
    }

    private function beginTransaction(array $state, string $previous, ?string $backup = null): void
    {
        ReleaseControl::write($this->root.'/control/transaction.json', ['previous' => $previous, 'restore' => $backup, 'state' => $state]);
    }

    private function completeTransaction(): void
    {
        $path = $this->root.'/control/transaction.json';
        if (is_file($path)) {
            if (! unlink($path)) {
                throw new RuntimeException('Cannot finish update transaction.');
            }
            ReleaseControl::syncDirectory(dirname($path));
        }
    }

    private function recover(array $transaction): void
    {
        $this->withRuntime(function () use ($transaction): void {
            $previous = $transaction['previous'];
            if (is_string($backup = $transaction['restore'] ?? null) && preg_match('/^[a-f0-9]{32}\.sqlite$/D', $backup)) {
                SqliteReleaseBackup::restoreQuiesced($this->root.'/backups/'.$backup, $this->database);
            }
            $this->activate($previous);
            $this->artisan($previous, 'mail-center:release-health');
            $state = $transaction['state'];
            $this->finish($state, 'recovered');
            $this->completeTransaction();
        });
    }

    private function phase(array &$state, string $stage): void
    {
        $state['phase'] = $stage;
        $this->save($state);
    }

    private function finish(array &$state, string $outcome): void
    {
        $state['phase'] = $outcome;
        $state['history'] = array_slice([
            ['action' => $state['action'] ?? '', 'outcome' => $outcome, 'at' => gmdate(DATE_ATOM), 'version' => $this->control->current()['version'] ?? null],
            ...($state['history'] ?? []),
        ], 0, 25);
        $this->save($state);
    }

    private function save(array $state): void
    {
        ReleaseControl::write($this->root.'/control/state.json', $state);
    }

    private function locked(callable $action): void
    {
        $this->lock($this->root.'/control/worker.lock', LOCK_EX | LOCK_NB, $action);
    }

    private function withRuntime(callable $action): void
    {
        $this->lock($this->root.'/control/runtime.lock', LOCK_EX, $action);
    }

    private function lock(string $path, int $flags, callable $action): void
    {
        $file = fopen($path, 'rb');
        if (! $file) {
            throw new RuntimeException('Operation lock is unavailable.');
        }
        try {
            if (! flock($file, $flags)) {
                throw new RuntimeException('An operation is already active.');
            }
            $action();
        } finally {
            fclose($file);
        }
    }

    private function requireDisk(int $minimum): void
    {
        $free = disk_free_space($this->root);
        if ($free === false || $free < $minimum) {
            throw new RuntimeException('Insufficient free space for a protected update.');
        }
    }

    private function prune(array $state): void
    {
        $backups = glob($this->root.'/backups/*.sqlite') ?: [];
        usort($backups, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
        foreach (array_slice($backups, 5) as $path) {
            unlink($path);
        }
        $retained = [$this->active(), $state['previous'] ?? null];
        foreach (glob($this->root.'/releases/*', GLOB_ONLYDIR) ?: [] as $path) {
            if (in_array(basename($path), $retained, true) || ! preg_match('/^[a-f0-9]{32}$/D', basename($path)) || is_link($path)) {
                continue;
            }
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($files as $file) {
                $file->isDir() && ! $file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }
            rmdir($path);
        }
    }
}
