<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\WhiteLabel\SignedLicense;
use App\Services\WhiteLabel\CommercialSiteOsUpdater;
use App\Services\WhiteLabel\SignedCommercialRelease;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class WhiteLabelLicenseTest extends TestCase
{
    public function test_license_unavailable_when_no_file(): void
    {
        Config::set('white-label.license_public_key', base64_encode(str_repeat('x', SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES)));
        $license = $this->app->make(SignedLicense::class);
        $status = $license->status();
        $this->assertSame('license_not_installed', $status['status']);
        $this->assertFalse($status['commercial_license_issued']);
        $this->assertTrue($status['core_available']);
        $this->assertFalse($status['updates_active']);
    }

    public function test_edition_defaults_to_starter_without_license(): void
    {
        $license = $this->app->make(SignedLicense::class);
        $this->assertSame('starter', $license->edition());
    }

    public function test_updates_inactive_without_license(): void
    {
        $license = $this->app->make(SignedLicense::class);
        $this->assertFalse($license->updatesActive());
    }

    public function test_license_not_found_when_key_missing(): void
    {
        Config::set('white-label.license_public_key', '');
        $license = $this->app->make(SignedLicense::class);
        $status = $license->status();
        $this->assertFalse($status['commercial_license_issued']);
    }

    public function test_signed_commercial_release_rejects_siteos_via_legacy_verify(): void
    {
        $this->expectException(\App\Services\WhiteLabel\ProviderUnavailable::class);
        Config::set('white-label.release_public_key', base64_encode(str_repeat('a', SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES)));
        $release = $this->app->make(SignedCommercialRelease::class);
        $release->verify('/nonexistent/file.zip', '{}', base64_encode(str_repeat('z', SODIUM_CRYPTO_SIGN_BYTES)));
    }

    public function test_signed_commercial_release_rejects_descriptor_with_wrong_key(): void
    {
        $this->expectException(\App\Services\WhiteLabel\ProviderUnavailable::class);
        $keypair = sodium_crypto_sign_keypair();
        $publicKey = sodium_crypto_sign_publickey($keypair);
        $wrongPair = sodium_crypto_sign_keypair();
        $wrongSecretKey = sodium_crypto_sign_secretkey($wrongPair);

        Config::set('white-label.release_public_key', base64_encode($publicKey));
        $descriptor = json_encode([
            'project' => CommercialSiteOsUpdater::PROJECT,
            'format'  => CommercialSiteOsUpdater::MANIFEST_FORMAT,
            'available_version' => '0.4.0',
            'migration_fingerprint' => str_repeat('a', 64),
            'commit' => str_repeat('b', 40),
            'sha256' => str_repeat('c', 64),
        ]);
        $signature = base64_encode(sodium_crypto_sign_detached($descriptor, $wrongSecretKey));
        $release = $this->app->make(SignedCommercialRelease::class);
        $release->verifyDescriptor($descriptor, $signature);
    }

    public function test_signed_commercial_release_accepts_valid_descriptor(): void
    {
        $keypair = sodium_crypto_sign_keypair();
        $publicKey = sodium_crypto_sign_publickey($keypair);
        $secretKey = sodium_crypto_sign_secretkey($keypair);

        Config::set('white-label.release_public_key', base64_encode($publicKey));
        $descriptor = json_encode([
            'project' => CommercialSiteOsUpdater::PROJECT,
            'format'  => CommercialSiteOsUpdater::MANIFEST_FORMAT,
            'available_version' => '0.4.0',
            'migration_fingerprint' => str_repeat('a', 64),
            'commit' => str_repeat('b', 40),
            'sha256' => str_repeat('c', 64),
        ]);
        $signature = base64_encode(sodium_crypto_sign_detached($descriptor, $secretKey));
        $release = $this->app->make(SignedCommercialRelease::class);
        $result = $release->verifyDescriptor($descriptor, $signature);
        $this->assertSame('0.4.0', $result['available_version']);
        $this->assertSame(CommercialSiteOsUpdater::PROJECT, $result['project']);
    }

    public function test_signed_commercial_release_rejects_corporate_manifest_via_siteos_path(): void
    {
        $this->expectException(\App\Services\WhiteLabel\ProviderUnavailable::class);
        $keypair = sodium_crypto_sign_keypair();
        $publicKey = sodium_crypto_sign_publickey($keypair);
        $secretKey = sodium_crypto_sign_secretkey($keypair);

        Config::set('white-label.release_public_key', base64_encode($publicKey));
        $descriptor = json_encode([
            'project' => 'corporate-white-label',
            'format'  => 'corporate-white-label-v1',
            'available_version' => '1.1.0',
            'migration_fingerprint' => str_repeat('a', 64),
            'commit' => str_repeat('b', 40),
            'sha256' => str_repeat('c', 64),
        ]);
        $signature = base64_encode(sodium_crypto_sign_detached($descriptor, $secretKey));
        $release = $this->app->make(SignedCommercialRelease::class);
        $release->verifyDescriptor($descriptor, $signature);
    }

    public function test_commercial_updater_status_reports_unconfigured_without_manifest_url(): void
    {
        Config::set('white-label.siteos_manifest_url', '');
        $updater = $this->app->make(CommercialSiteOsUpdater::class);
        $status = $updater->status();
        $this->assertFalse($status['configured']);
        $this->assertSame('siteos-stable', $status['channel']);
        $this->assertFalse($status['updates_entitled']);
    }

    public function test_commercial_updater_check_refuses_without_entitlement(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/entitlement/i');
        Config::set('white-label.siteos_manifest_url', 'https://siteos-releases.nexvary.com/manifest.json');
        $updater = $this->app->make(CommercialSiteOsUpdater::class);
        $updater->check();
    }

    public function test_commercial_updater_install_refuses_without_entitlement(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/entitlement/i');
        $updater = $this->app->make(CommercialSiteOsUpdater::class);
        $updater->install(['update_available' => true, 'available_version' => '9.9.9', 'descriptor' => '{}', 'signature' => '', 'sha256' => '', 'download_url' => '']);
    }
}
