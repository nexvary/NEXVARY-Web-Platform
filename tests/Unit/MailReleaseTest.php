<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\MailCenter\Release\MailRelease;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MailReleaseTest extends TestCase
{
    #[DataProvider('invalidManifest')]
    public function test_signed_envelopes_are_product_and_path_scoped(array $override, string $error): void
    {
        [$envelope, $key] = $this->envelope($override);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($error);
        MailRelease::verify($envelope, $key);
    }

    public static function invalidManifest(): array
    {
        return [
            'website' => [['edition' => 'website'], 'Incompatible'],
            'traversal' => [['extra' => 'vendor/../../.env'], 'Protected'],
            'protected cache' => [['extra' => 'bootstrap/cache/config.php'], 'Protected'],
            'protected config' => [['extra' => 'public/assets/.env'], 'Protected'],
            'schema mismatch' => [['schema' => str_repeat('1', 64)], 'Schema fingerprint'],
        ];
    }

    public function test_invalid_signature_and_modified_payload_are_rejected(): void
    {
        [$envelope, $key] = $this->envelope();
        $data = json_decode($envelope, true, flags: JSON_THROW_ON_ERROR);
        $data['manifest'] = base64_encode(str_replace('2.0.1', '2.0.9', base64_decode($data['manifest'])));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid Mail Center release signature');
        MailRelease::verify(json_encode($data, JSON_THROW_ON_ERROR), $key);
    }

    public function test_compatible_signed_release_rejects_modified_archive_bytes(): void
    {
        [$envelope, $key] = $this->envelope();
        $manifest = MailRelease::verify($envelope, $key);
        MailRelease::assertCompatible($manifest, ['version' => '2.0.0', 'schema' => $manifest['schema']]);
        $archive = tempnam(sys_get_temp_dir(), 'mail-release-');
        try {
            file_put_contents($archive, 'modified package');
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Archive checksum mismatch');
            MailRelease::extract($archive, $archive.'-stage', $manifest);
        } finally {
            unlink($archive);
        }
    }

    private function envelope(array $override = []): array
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 3072]);
        $hash = str_repeat('a', 64);
        $entries = array_fill_keys(['artisan', 'vendor/autoload.php', 'bootstrap/app.php', 'public/index.php', 'public/build/manifest.json'], $hash);
        if (isset($override['extra'])) {
            $entries[$override['extra']] = $hash;
            unset($override['extra']);
        }
        $schema = MailRelease::schema($entries);
        $data = array_replace([
            'format' => MailRelease::FORMAT, 'product' => 'nexvary-mail-center', 'edition' => 'mail-center',
            'package' => MailRelease::PACKAGE, 'version' => '2.0.1', 'minimum_version' => '2.0.0',
            'php_minimum' => '8.4.1', 'php_before' => '9.0.0',
            'commit' => str_repeat('a', 40), 'package_sha256' => $hash, 'schema' => $schema,
            'from_schema' => $schema, 'migrations' => 'none', 'notes' => 'Synthetic release', 'entries' => $entries,
        ], $override);
        $payload = json_encode($data, JSON_THROW_ON_ERROR);
        openssl_sign($payload, $signature, $key, OPENSSL_ALGO_SHA256);

        return [json_encode(['manifest' => base64_encode($payload), 'signature' => base64_encode($signature)], JSON_THROW_ON_ERROR), openssl_pkey_get_details($key)['key']];
    }
}
