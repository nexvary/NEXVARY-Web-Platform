<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

final class SignedCommercialRelease
{
    /** Verify corporate white-label release (archive path required for hash check). */
    public function verify(string $archive, string $descriptor, string $signature): array
    {
        return $this->verifyInternal($descriptor, $signature, 'corporate-white-label', 'corporate-white-label-v1', $archive);
    }

    /**
     * Verify a SiteOS release descriptor (no archive path — hash is embedded in descriptor).
     * Called by CommercialSiteOsUpdater before downloading and again after staging.
     */
    public function verifyDescriptor(string $descriptor, string $signature): array
    {
        return $this->verifyInternal($descriptor, $signature, CommercialSiteOsUpdater::PROJECT, CommercialSiteOsUpdater::MANIFEST_FORMAT, null);
    }

    private function verifyInternal(
        string $descriptor,
        string $signature,
        string $expectedProject,
        string $expectedFormat,
        ?string $archive,
    ): array {
        $publicKey = base64_decode((string) config('white-label.release_public_key'), true);
        $detached  = base64_decode(trim($signature), true);

        if (! function_exists('sodium_crypto_sign_verify_detached')
            || ! is_string($publicKey) || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || ! is_string($detached) || strlen($detached) !== SODIUM_CRYPTO_SIGN_BYTES
            || strlen($descriptor) > 8192
            || ! sodium_crypto_sign_verify_detached($detached, $descriptor, $publicKey)) {
            throw new ProviderUnavailable('A configured publisher key and valid detached release signature are required.');
        }

        $release = json_decode($descriptor, true, flags: JSON_THROW_ON_ERROR);

        if (($release['project'] ?? null) !== $expectedProject
            || ($release['format'] ?? null) !== $expectedFormat
            || ! preg_match('/^[0-9]+\.[0-9]+\.[0-9]+(?:-[A-Za-z0-9.-]+)?$/D', $release['available_version'] ?? '')
            || ! preg_match('/^[a-f0-9]{64}$/D', $release['migration_fingerprint'] ?? '')
            || ! preg_match('/^[a-f0-9]{40}$/D', $release['commit'] ?? '')
            || ! preg_match('/^[a-f0-9]{64}$/D', $release['sha256'] ?? '')) {
            throw new ProviderUnavailable('The release descriptor fields are invalid or mismatched.');
        }

        if ($archive !== null) {
            if (! is_file($archive) || is_link($archive)
                || ! hash_equals((string) $release['sha256'], (string) hash_file('sha256', $archive))) {
                throw new ProviderUnavailable('The release archive checksum is invalid.');
            }
        }

        return $release;
    }
}
