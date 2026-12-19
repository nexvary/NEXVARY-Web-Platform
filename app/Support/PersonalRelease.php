<?php

namespace App\Support;

use RuntimeException;

final class PersonalRelease
{
    public const VERSION = '1.0.0-rc.6.41';

    public static function verify(string $root, string $version, string $current): array
    {
        if (! preg_match('/^\d+\.\d+\.\d+(?:-rc\.\d+(?:\.\d+)?)?$/D', $version)) {
            throw new RuntimeException('version');
        }
        $prefix = $root.'/me-releases/NEXVARY-ME-'.$version;
        $key = trim((string) @file_get_contents($root.'/me-trust.pub'));
        $raw = @file_get_contents($prefix.'.json', false, null, 0, 4097);
        $signature = trim((string) @file_get_contents($prefix.'.sig'));
        $data = self::manifest($version, $current, $key, $raw ?: '', $signature);
        if (! is_file($prefix.'.files.json') || ! hash_equals($data['files_sha256'], hash_file('sha256', $prefix.'.files.json'))) {
            throw new RuntimeException('inventory');
        }
        foreach (['gd', 'pdo', 'zip', 'mbstring', 'openssl', 'fileinfo', 'curl', 'xml'] as $extension) {
            if (! extension_loaded($extension)) {
                throw new RuntimeException('extension');
            }
        }
        if (! is_file($prefix.'.zip') || ! hash_equals($data['sha256'], hash_file('sha256', $prefix.'.zip'))) {
            throw new RuntimeException('checksum');
        }

        return $data;
    }

    public static function manifest(string $version, string $current, string $key, string $raw, string $signature): array
    {
        if (! preg_match('/^\d+\.\d+\.\d+(?:-rc\.\d+(?:\.\d+)?)?$/D', $version) || ! version_compare($version, $current, '>')) {
            throw new RuntimeException('version');
        }
        if (! $raw || strlen($raw) > 4096 || ! preg_match('/^[a-f0-9]{64}$/D', $key) || ! preg_match('/^[a-f0-9]{128}$/D', $signature) ||
          ! sodium_crypto_sign_verify_detached(hex2bin($signature), $raw, hex2bin($key))) {
            throw new RuntimeException('signature');
        }
        $data = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
        if ($data['product'] !== 'NEXVARY-ME' || $data['version'] !== $version || ! in_array($current, $data['from'], true) || version_compare(PHP_VERSION, $data['php'], '<')) {
            throw new RuntimeException('compatibility');
        }
        if (! isset($data['source'],$data['files_sha256'],$data['signer_sha256'])
            || ! preg_match('/^[a-f0-9]{40}$/D', $data['source'])
            || ! hash_equals(hash('sha256', hex2bin($key)), $data['signer_sha256'])) {
            throw new RuntimeException('publisher');
        }
        foreach (['files_sha256', 'sha256'] as $field) {
            if (! preg_match('/^[a-f0-9]{64}$/D', $data[$field] ?? '')) {
                throw new RuntimeException('checksum');
            }
        }

        return $data;
    }

    public static function reason(string $code, bool $ar): string
    {
        $text = match ($code) {
            'version' => ['Already installed or unsupported version.', 'الإصدار مثبت بالفعل أو غير مدعوم.'],
            'signature','publisher' => ['Publisher signature or pinned key is invalid.', 'التوقيع أو مفتاح الناشر المثبّت غير صالح.'],
            'inventory' => ['The file inventory is missing or has changed.', 'فهرس الملفات مفقود أو تغيّر.'],
            'checksum' => ['The package is missing or has changed.', 'الحزمة مفقودة أو تغيّرت.'],
            'extension','compatibility' => ['The release is incompatible with this installation.', 'الإصدار غير متوافق مع هذا التثبيت.'],
            default => ['Release verification failed.', 'تعذّر التحقق من الإصدار.'],
        };

        return $text[(int) $ar];
    }

    public static function catalog(string $root, ?array &$errors = null): array
    {
        $list = [];
        $manifests = array_filter(glob($root.'/me-releases/NEXVARY-ME-*.json') ?: [], fn ($file) => ! str_ends_with($file, '.files.json'));
        usort($manifests, static fn ($a, $b) => version_compare(substr(basename($b, '.json'), 11), substr(basename($a, '.json'), 11)));
        foreach (array_slice($manifests, 0, 20) as $file) {
            $version = substr(basename($file, '.json'), 11);
            try {
                $list[$version] = self::verify($root, $version, self::VERSION);
            } catch (\Throwable $e) {
                $errors[$version] = $e->getMessage();
                $list[$version] = null;
            }
        }

        return $list;
    }
}
