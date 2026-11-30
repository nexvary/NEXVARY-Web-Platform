<?php

declare(strict_types=1);

namespace App\MailCenter\Release;

use App\Support\ReleaseArchive;
use RuntimeException;

final class MailRelease
{
    public const FORMAT = 'nexvary-mail-update-v1';

    public const PACKAGE = 'NEXVARY-Mail-update.zip';

    public const MANIFEST = 'mail-update-manifest.json';

    public static function verify(string $envelope, string $publicKey): array
    {
        if (strlen($envelope) > 6 * 1024 * 1024) {
            throw new RuntimeException('Release manifest exceeds its size limit.');
        }
        $signed = json_decode($envelope, true, flags: JSON_THROW_ON_ERROR);
        $payload = isset($signed['manifest']) && is_string($signed['manifest']) ? base64_decode($signed['manifest'], true) : false;
        $signature = isset($signed['signature']) && is_string($signed['signature']) ? base64_decode($signed['signature'], true) : false;
        $key = openssl_pkey_get_public($publicKey);
        $details = $key ? openssl_pkey_get_details($key) : false;
        if ($payload === false || $signature === false || ! $details || $details['type'] !== OPENSSL_KEYTYPE_RSA
            || $details['bits'] < 3072 || openssl_verify($payload, $signature, $key, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException('Invalid Mail Center release signature.');
        }

        $manifest = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
        if (($manifest['format'] ?? null) !== self::FORMAT || ($manifest['product'] ?? null) !== 'nexvary-mail-center'
            || ($manifest['edition'] ?? null) !== 'mail-center' || ($manifest['package'] ?? null) !== self::PACKAGE
            || ! self::version($manifest['version'] ?? null) || ! self::version($manifest['minimum_version'] ?? null)
            || ! self::version($manifest['php_minimum'] ?? null) || ! self::version($manifest['php_before'] ?? null)
            || ! self::hex($manifest['commit'] ?? null, 40) || ! self::hex($manifest['package_sha256'] ?? null, 64)
            || ! self::hex($manifest['schema'] ?? null, 64) || ! self::hex($manifest['from_schema'] ?? null, 64)
            || ! is_string($manifest['notes'] ?? null) || strlen($manifest['notes']) > 8000
            || ! in_array($manifest['migrations'] ?? null, ['none', 'additive'], true)
            || ! is_array($manifest['entries'] ?? null) || count($manifest['entries']) > 20000
            || ! isset($manifest['entries']['artisan'], $manifest['entries']['vendor/autoload.php'],
                $manifest['entries']['bootstrap/app.php'], $manifest['entries']['public/index.php'], $manifest['entries']['public/build/manifest.json'])) {
            throw new RuntimeException('Incompatible Mail Center release metadata.');
        }

        foreach ($manifest['entries'] as $path => $hash) {
            self::validatePath((string) $path);
            if (! self::hex($hash, 64)) {
                throw new RuntimeException('Invalid Mail Center file checksum.');
            }
        }

        if (! hash_equals($manifest['schema'], self::schema($manifest['entries']))) {
            throw new RuntimeException('Schema fingerprint does not match the migration inventory.');
        }

        return $manifest;
    }

    public static function assertCompatible(array $manifest, array $installed): void
    {
        self::assertRuntime($manifest);
        if (version_compare($manifest['version'], $installed['version'], '<=')
            || version_compare($manifest['minimum_version'], $installed['version'], '>')
            || ! hash_equals($manifest['from_schema'], $installed['schema'])
            || ($manifest['migrations'] === 'none' && $manifest['schema'] !== $installed['schema'])) {
            throw new RuntimeException('Release does not support the installed version, runtime or schema.');
        }
    }

    public static function assertRuntime(array $manifest): void
    {
        if (version_compare(PHP_VERSION, $manifest['php_minimum'], '<')
            || version_compare(PHP_VERSION, $manifest['php_before'], '>=')
            || ! extension_loaded('pdo_sqlite') || ! extension_loaded('zip')) {
            throw new RuntimeException('Release does not support this PHP runtime.');
        }
    }

    public static function extract(string $archive, string $stage, array $manifest): void
    {
        $zip = ReleaseArchive::open($archive, $manifest['package_sha256']);
        try {
            ReleaseArchive::extract($zip, $stage, $manifest['entries'], self::validatePath(...));
        } finally {
            $zip->close();
        }
    }

    public static function schema(array $entries): string
    {
        $migrations = array_filter($entries, static fn (string $path): bool => (
            str_starts_with($path, 'database/migrations/') || str_starts_with($path, 'app/MailCenter/Database/Migrations/')
        ) && str_ends_with($path, '.php'), ARRAY_FILTER_USE_KEY);
        ksort($migrations, SORT_STRING);
        $fingerprints = '';
        foreach ($migrations as $path => $hash) {
            $fingerprints .= $path.' '.$hash."\n";
        }

        return hash('sha256', $fingerprints);
    }

    public static function validatePath(string $name): void
    {
        if (! preg_match('~^(?:artisan|composer\.(?:json|lock)|public/index\.php|(?:app|bootstrap|config|lang|resources|routes|vendor|database/migrations|public/(?:build|assets))/(?:[A-Za-z0-9_@-][A-Za-z0-9_@.-]*/)*[A-Za-z0-9_@-][A-Za-z0-9_@.-]*)$~D', $name)
            || str_starts_with($name, 'bootstrap/cache/')) {
            throw new RuntimeException('Protected or unsafe Mail Center package path.');
        }
    }

    private static function version(mixed $value): bool
    {
        return is_string($value) && preg_match('/^\d{1,6}\.\d{1,6}\.\d{1,6}$/D', $value) === 1;
    }

    private static function hex(mixed $value, int $length): bool
    {
        return is_string($value) && strlen($value) === $length && ctype_xdigit($value) && strtolower($value) === $value;
    }
}
