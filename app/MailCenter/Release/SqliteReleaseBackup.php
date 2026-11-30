<?php

declare(strict_types=1);

namespace App\MailCenter\Release;

use RuntimeException;
use SQLite3;

final class SqliteReleaseBackup
{
    public static function copy(string $source, string $destination): void
    {
        if (is_link($source) || ! is_file($source) || file_exists($destination) || is_link($destination)) {
            throw new RuntimeException('SQLite backup paths are not safe.');
        }

        $input = new SQLite3($source, SQLITE3_OPEN_READONLY);
        $output = new SQLite3($destination, SQLITE3_OPEN_CREATE | SQLITE3_OPEN_READWRITE);
        try {
            $input->busyTimeout(3000);
            $output->busyTimeout(3000);
            if (! $input->backup($output) || $output->querySingle('PRAGMA integrity_check') !== 'ok') {
                throw new RuntimeException('SQLite integrity verification failed.');
            }
        } finally {
            $output->close();
            $input->close();
        }

        if (! chmod($destination, 0660)) {
            throw new RuntimeException('Cannot protect the SQLite backup.');
        }
        ReleaseControl::syncDirectory(dirname($destination));
    }

    public static function restoreQuiesced(string $backup, string $database): void
    {
        $temporary = dirname($database).'/.restore-'.bin2hex(random_bytes(16));
        self::copy($backup, $temporary);
        $original = new SQLite3($database, SQLITE3_OPEN_READWRITE);
        try {
            $original->busyTimeout(3000);
            if (strtolower((string) $original->querySingle('PRAGMA journal_mode=DELETE')) !== 'delete') {
                throw new RuntimeException('Cannot checkpoint the stopped SQLite database.');
            }
        } finally {
            $original->close();
        }

        if (file_exists($database.'-wal') || file_exists($database.'-shm') || ! rename($temporary, $database)) {
            throw new RuntimeException('Cannot restore the stopped SQLite database.');
        }
        ReleaseControl::syncDirectory(dirname($database));
    }
}
