<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\WhiteLabel\MigrationFingerprint;
use App\Services\WhiteLabel\ProviderUnavailable;
use App\Services\WhiteLabel\SignedCommercialRelease;
use Tests\TestCase;

final class WhiteLabelSignedReleaseTest extends TestCase
{
    public function test_detached_signature_binds_archive_product_and_migration_baseline(): void
    {
        $archive = tempnam(sys_get_temp_dir(), 'signed-update-');
        try {
            file_put_contents($archive, 'test archive bytes');
            $keypair = sodium_crypto_sign_keypair();
            $public = sodium_crypto_sign_publickey($keypair);
            $secret = sodium_crypto_sign_secretkey($keypair);
            config(['white-label.release_public_key' => base64_encode($public)]);
            $descriptor = json_encode(['project' => 'corporate-white-label', 'format' => 'corporate-white-label-v1', 'available_version' => '0.2.1', 'commit' => str_repeat('a', 40), 'sha256' => hash_file('sha256', $archive), 'migration_fingerprint' => MigrationFingerprint::current()], JSON_THROW_ON_ERROR);
            $signature = base64_encode(sodium_crypto_sign_detached($descriptor, $secret));
            $release = app(SignedCommercialRelease::class)->verify($archive, $descriptor, $signature);
            $this->assertSame('0.2.1', $release['available_version']);
            file_put_contents($archive, 'tampered archive');
            $this->expectException(ProviderUnavailable::class);
            app(SignedCommercialRelease::class)->verify($archive, $descriptor, $signature);
        } finally {
            unlink($archive);
        }
    }

    public function test_missing_publisher_key_or_invalid_signature_cannot_authorize_update(): void
    {
        config(['white-label.release_public_key' => null]);
        $this->expectException(ProviderUnavailable::class);
        app(SignedCommercialRelease::class)->verify('/missing.zip', '{}', 'invalid');
    }
}
