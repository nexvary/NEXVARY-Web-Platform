<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

final class SignedCommercialRelease
{
    public function verify(string $archive, string $descriptor, string $signature): array
    {
        $publicKey = base64_decode((string) config('white-label.release_public_key'), true);
        $detached = base64_decode(trim($signature), true);
        if (! function_exists('sodium_crypto_sign_verify_detached') || ! is_string($publicKey) || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || ! is_string($detached) || strlen($detached) !== SODIUM_CRYPTO_SIGN_BYTES || strlen($descriptor) > 8192
            || ! sodium_crypto_sign_verify_detached($detached, $descriptor, $publicKey)) {
            throw new ProviderUnavailable('A configured publisher key and valid detached release signature are required.');
        }
        $release = json_decode($descriptor, true, flags: JSON_THROW_ON_ERROR);
        if (($release['project'] ?? null) !== 'corporate-white-label' || ($release['format'] ?? null) !== 'corporate-white-label-v1'
            || ! preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+(?:-[A-Za-z0-9.-]+)?$/D', $release['available_version'] ?? '')
            || ! preg_match('/^[a-f0-9]{64}$/D', $release['migration_fingerprint'] ?? '')
            || ! preg_match('/^[a-f0-9]{40}$/D', $release['commit'] ?? '') || ! preg_match('/^[a-f0-9]{64}$/D', $release['sha256'] ?? '')
            || ! is_file($archive) || is_link($archive) || ! hash_equals($release['sha256'], hash_file('sha256', $archive))) {
            throw new ProviderUnavailable('The commercial release descriptor or archive checksum is invalid.');
        }

        return $release;
    }
}
