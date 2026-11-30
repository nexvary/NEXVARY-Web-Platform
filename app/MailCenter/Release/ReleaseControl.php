<?php

declare(strict_types=1);

namespace App\MailCenter\Release;

use RuntimeException;

final class ReleaseControl
{
    public function __construct(public readonly string $root) {}

    public function state(): array
    {
        return self::read($this->root.'/control/state.json');
    }

    public function current(): array
    {
        return self::read($this->root.'/current/NEXVARY-MAIL-RELEASE.json');
    }

    public function request(string $action, ?array $candidate = null): void
    {
        if (! in_array($action, ['check', 'install', 'rollback', 'backup'], true) || (in_array($action, ['install', 'rollback'], true) && $candidate === null)) {
            throw new RuntimeException('Invalid update operation.');
        }

        $directory = $this->root.'/requests';
        $temporary = $directory.'/'.bin2hex(random_bytes(16)).'.json';
        self::write($temporary, [
            'action' => $action,
            'version' => $candidate['available_version'] ?? null,
            'sha256' => $candidate['sha256'] ?? null,
        ]);
        try {
            if (! @link($temporary, $directory.'/pending.json')) {
                throw new RuntimeException('An operation is already queued, or the update service is unavailable.');
            }
        } finally {
            unlink($temporary);
        }
    }

    public static function read(string $path): array
    {
        if (! is_file($path) || is_link($path)) {
            return [];
        }

        $raw = file_get_contents($path, length: 2 * 1024 * 1024);
        $value = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);

        return is_array($value) ? $value : [];
    }

    public static function write(string $path, array $data): void
    {
        $temporary = dirname($path).'/.'.bin2hex(random_bytes(16));
        $stream = fopen($temporary, 'xb');
        if (! $stream) {
            throw new RuntimeException('Cannot create operation state.');
        }

        try {
            $payload = json_encode($data, JSON_THROW_ON_ERROR)."\n";
            if (fwrite($stream, $payload) !== strlen($payload) || ! fsync($stream) || ! chmod($temporary, 0640) || ! rename($temporary, $path)) {
                throw new RuntimeException('Cannot persist operation state.');
            }
            self::syncDirectory(dirname($path));
        } finally {
            fclose($stream);
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    public static function syncDirectory(string $path): void
    {
        $handle = fopen($path, 'rb');
        if (! $handle) {
            throw new RuntimeException('Cannot open operation directory.');
        }
        try {
            if (! fsync($handle)) {
                throw new RuntimeException('Cannot persist operation directory.');
            }
        } finally {
            fclose($handle);
        }
    }
}
