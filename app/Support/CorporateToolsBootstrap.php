<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/** Explicit, additive initialization after a legacy code-only dashboard update. */
final class CorporateToolsBootstrap
{
    public const TABLES = ['white_label_seo_audits', 'white_label_integrity_baselines', 'white_label_access_policies', 'white_label_request_metrics', 'white_label_security_events', 'white_label_alerts', 'white_label_alert_deliveries', 'white_label_integrations', 'white_label_provider_snapshots', 'white_label_site_scans', 'white_label_delivery_attempts', 'white_label_scheduled_runs'];

    public function state(): string
    {
        if (Brand::enabled() || ! SiteTools::enabled()) {
            return 'disabled';
        }
        try {
            if (! Schema::hasTable('migrations') || ! Schema::hasTable('users')) {
                return 'unavailable';
            }
            $count = count(array_intersect(self::TABLES, Schema::getTableListing(null, false)));

            return $count === count(self::TABLES) && Schema::hasColumn('white_label_alert_deliveries', 'finished_at') ? 'ready' : ($count === 0 ? 'pending' : 'partial');
        } catch (Throwable) {
            return 'unavailable';
        }
    }

    public function initialize(): array
    {
        if (PHP_SAPI !== 'cli') {
            throw new RuntimeException('Initialization requires the protected CLI worker.');
        }
        $root = storage_path('app/updates');
        if (! is_dir($root) && ! mkdir($root, 0700, true)) {
            throw new RuntimeException('Protected update storage unavailable.');
        }
        $lock = fopen($root.'/install.lock', 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Another update is active.');
        }
        $maintenance = false;
        try {
            if (is_file(storage_path('framework/down'))) {
                throw new RuntimeException('An existing maintenance session must finish first.');
            }
            $state = $this->state();
            if ($state === 'ready') {
                return ['state' => 'ready'];
            }
            if ($state !== 'pending') {
                throw new RuntimeException('Initialization requires a clean corporate module schema. Partial schemas require recovery review.');
            }
            $path = is_dir(app_path('Support/SiteToolsMigrations')) ? app_path('Support/SiteToolsMigrations') : database_path('migrations');
            $files = glob($path.'/2026_11_1*.php') ?: [];
            sort($files);
            if (count($files) !== 6) {
                throw new RuntimeException('The complete six-migration module bundle is required.');
            }
            $names = array_map(fn ($file) => pathinfo($file, PATHINFO_FILENAME), $files);
            if (DB::table('migrations')->whereIn('migration', $names)->exists()) {
                throw new RuntimeException('Migration ledger and module schema disagree.');
            }
            if (Artisan::call('down', ['--retry' => 30]) !== 0) {
                throw new RuntimeException('Cannot enter maintenance.');
            }
            $maintenance = true;
            $job = $root.'/schema-'.bin2hex(random_bytes(12));
            if (! mkdir($job, 0700)) {
                throw new RuntimeException('Cannot create a protected backup directory.');
            }
            $backup = $this->backup($job);
            $record = ['state' => 'backed_up', 'driver' => config('database.default'), 'backup_sha256' => hash_file('sha256', $backup), 'created_at' => now()->toIso8601String()];
            $this->record($job, $record);
            try {
                if (Artisan::call('migrate', ['--path' => $files, '--realpath' => true, '--force' => true]) !== 0 || $this->state() !== 'ready') {
                    throw new RuntimeException('Module initialization failed.');
                }
            } catch (Throwable $failure) {
                // No module tables existed before this operation; never drop customer tables.
                foreach (array_reverse(self::TABLES) as $table) {
                    Schema::dropIfExists($table);
                }
                DB::table('migrations')->whereIn('migration', $names)->delete();
                $this->record($job, array_replace($record, ['state' => 'failed_module_removed']));
                throw new RuntimeException('Initialization failed; only newly created module tables were removed. Protected database backup retained.', 0, $failure);
            }
            $this->record($job, array_replace($record, ['state' => 'ready']));

            return ['state' => 'ready', 'backup_id' => basename($job)];
        } catch (Throwable $failure) {
            // If cleanup itself failed, keep maintenance for protected recovery.
            if (! in_array($this->state(), ['pending', 'ready'], true)) {
                $maintenance = false;
            }
            throw $failure;
        } finally {
            if ($maintenance) {
                if (Artisan::call('up') !== 0 || is_file(storage_path('framework/down'))) {
                    throw new RuntimeException('Module operation completed but maintenance needs protected recovery.');
                }
            }
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function backup(string $job): string
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        if ($driver === 'sqlite') {
            $path = $job.'/database.sqlite';
            $connection->unprepared('VACUUM INTO '.$connection->getPdo()->quote($path));
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            $nonTransactional = $connection->selectOne("SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' AND engine <> 'InnoDB'");
            if ((int) $nonTransactional->total > 0) {
                throw new RuntimeException('Automatic backup requires transactional InnoDB tables.');
            }
            $binary = (new ExecutableFinder)->find('mysqldump') ?? (new ExecutableFinder)->find('mariadb-dump');
            if (! $binary) {
                throw new RuntimeException('Database backup utility unavailable; no schema changes were made.');
            }
            $config = $connection->getConfig();
            $escape = static function (string $value): string {
                if (str_contains($value, "\n") || str_contains($value, "\r") || str_contains($value, "\0")) {
                    throw new RuntimeException('Unsupported backup configuration.');
                }

                return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
            };
            $credentials = $job.'/backup.cnf';
            $path = $job.'/database.sql';
            $content = "[client]\nuser=".$escape((string) $config['username'])."\npassword=".$escape((string) ($config['password'] ?? ''))."\nhost=".$escape((string) ($config['host'] ?? 'localhost'))."\nport=".(int) ($config['port'] ?? 3306)."\n";
            if (filled($config['unix_socket'] ?? null)) {
                $content .= 'socket='.$escape((string) $config['unix_socket'])."\n";
            }
            file_put_contents($credentials, $content, LOCK_EX);
            chmod($credentials, 0600);
            try {
                $process = new Process([$binary, '--defaults-extra-file='.$credentials, '--single-transaction', '--quick', '--skip-lock-tables', '--hex-blob', '--no-tablespaces', '--result-file='.$path, (string) $config['database']]);
                $process->setTimeout(120);
                if ($process->run() !== 0) {
                    throw new RuntimeException('Database backup failed; no schema changes were made.');
                }
            } finally {
                unlink($credentials);
            }
        } else {
            throw new RuntimeException('Unsupported database backup driver.');
        }
        if (! is_file($path) || filesize($path) < 100) {
            throw new RuntimeException('Empty database backup; no schema changes were made.');
        }
        chmod($path, 0600);

        return $path;
    }

    private function record(string $job, array $record): void
    {
        if (file_put_contents($job.'/state.json', json_encode($record, JSON_THROW_ON_ERROR), LOCK_EX) === false) {
            throw new RuntimeException('Cannot persist protected initialization state.');
        }
        chmod($job.'/state.json', 0600);
    }
}
