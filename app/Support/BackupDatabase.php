<?php

declare(strict_types=1);

namespace App\Support;

use PDO;
use RuntimeException;
use Symfony\Component\Process\Process;

final class BackupDatabase
{
    public function __construct(private array $config) {}

    private function command(bool $dump): Process
    {
        $db = $this->config;
        $maria = $db['driver'] === 'mariadb';
        if (! in_array($db['driver'], ['mysql', 'mariadb'], true)
            || ! preg_match('/^[A-Za-z0-9_]+$/D', $db['database'])) {
            throw new RuntimeException('Unsupported database configuration');
        }
        $bin = $maria ? 'mariadb' : 'mysql';
        $command = [$dump ? ($maria ? 'mariadb-dump' : 'mysqldump') : $bin,
            '--no-defaults', '--default-character-set=utf8mb4', '--user='.$db['username']];
        if (! empty($db['unix_socket'])) {
            $command[] = '--socket='.$db['unix_socket'];
        } else {
            $command[] = '--host='.$db['host'];
            $command[] = '--port='.$db['port'];
        }
        if ($dump) {
            array_push($command, '--single-transaction', '--quick', '--hex-blob', '--skip-comments',
                '--order-by-primary', '--no-tablespaces', '--routines', '--events');
            if (! $maria) {
                $command[] = '--set-gtid-purged=OFF';
            }
        }
        $command[] = $db['database'];

        return new Process($command, null, ['MYSQL_PWD' => (string) ($db['password'] ?? '')], null, 600);
    }

    public static function checkSqlite(string $path): void
    {
        if (! is_file($path) || filesize($path) < 512 || is_link($path)) {
            throw new RuntimeException('Missing SQLite snapshot');
        }
        $copy = new PDO('sqlite:'.$path);
        $copy->exec('PRAGMA query_only=ON');
        if ($copy->query('PRAGMA integrity_check')->fetchColumn() !== 'ok'
            || $copy->query('PRAGMA foreign_key_check')->fetch() !== false
            || ! $copy->query("SELECT count(*) FROM sqlite_master WHERE type='table'")->fetchColumn()) {
            throw new RuntimeException('Database integrity check failed');
        }
    }

    public function export(PDO $connection, string $path): array
    {
        $driver = $this->config['driver'];
        if (file_exists($path) || is_link($path)) {
            throw new RuntimeException('Existing snapshot destination');
        }
        if ($driver === 'sqlite') {
            $connection->exec('VACUUM INTO '.$connection->quote($path));
            self::checkSqlite($path);
        } else {
            if ($connection->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE' AND engine <> 'InnoDB'")->fetchColumn()
                || ! $connection->query('SHOW TABLES')->fetchColumn()) {
                throw new RuntimeException('Transactional tables required');
            }
            $out = fopen($path, 'xb');
            try {
                $process = $this->command(true);
                $process->disableOutput();
                $process->run(static function ($type, $chunk) use ($out) {
                    if ($type === Process::OUT && fwrite($out, $chunk) !== strlen($chunk)) {
                        throw new RuntimeException('Incomplete database snapshot');
                    }
                });
                if (! $process->isSuccessful() || ! fflush($out) || ! fsync($out) || ftell($out) < 100) {
                    throw new RuntimeException('Database dump failed');
                }
            } finally {
                fclose($out);
            }
        }
        if (! chmod($path, 0600)) {
            throw new RuntimeException('Database snapshot not private');
        }

        return ['driver' => $driver, 'server' => $connection->getAttribute(PDO::ATTR_SERVER_VERSION),
            'sha256' => hash_file('sha256', $path), 'bytes' => filesize($path)];
    }

    /** Only an empty, separately provisioned rehearsal database is accepted. */
    public function rehearse(string $path, array $record, PDO $target): void
    {
        $name = $this->config['database'];
        if (! preg_match('/^nexvary_drill_[a-z0-9_]+$/D', $name)
            || $record['driver'] !== $this->config['driver']
            || ! hash_equals($record['sha256'], hash_file('sha256', $path))
            || $target->query('SELECT DATABASE()')->fetchColumn() !== $name
            || $target->query('SHOW TABLES')->fetchColumn()
            || $target->getAttribute(PDO::ATTR_SERVER_VERSION) !== $record['server']) {
            throw new RuntimeException('Require a compatible empty rehearsal database');
        }
        $process = $this->command(false);
        $input = fopen($path, 'rb');
        try {
            $process->setInput($input);
            $process->disableOutput();
            if ($process->run() !== 0) {
                throw new RuntimeException('Rehearsal import failed');
            }
        } finally {
            fclose($input);
        }
        $trial = $path.'.comparison-'.bin2hex(random_bytes(8));
        $result = $this->export($target, $trial);
        unlink($trial);
        if (! hash_equals($record['sha256'], $result['sha256'])) {
            throw new RuntimeException('Rehearsal content differs');
        }
    }
}
