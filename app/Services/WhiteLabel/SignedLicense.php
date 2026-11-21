<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Services\WhiteLabel\Contracts\LicenseProvider;

/**
 * Verifies a customer-issued SiteOS license file using Ed25519 (detached signature).
 *
 * File layout (storage/app/):
 *   nexvary-license.json  — license payload (UTF-8 JSON, no BOM)
 *   nexvary-license.sig   — base64-encoded Ed25519 detached signature over the JSON bytes
 *
 * No remote call is made. Works offline. The private signing key never leaves Nexvary.
 */
final class SignedLicense implements LicenseProvider
{
    public const PRODUCT = 'nexvary-siteos';

    public const EDITIONS = ['starter', 'professional', 'business'];

    public function status(): array
    {
        try {
            return $this->load();
        } catch (\Throwable) {
            return $this->unavailable('license_not_found');
        }
    }

    /** @throws \RuntimeException on any verification failure */
    public function verify(): array
    {
        return $this->load();
    }

    public function edition(): string
    {
        try {
            $data = $this->load();

            return in_array($data['edition'] ?? '', self::EDITIONS, true) ? (string) $data['edition'] : 'starter';
        } catch (\Throwable) {
            return 'starter';
        }
    }

    /** True when update entitlement has not expired and the domain matches. */
    public function updatesActive(): bool
    {
        try {
            $data = $this->load();

            return ($data['status'] ?? '') === 'active' && ($data['updates_active'] ?? false) === true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function load(): array
    {
        $jsonPath = storage_path('app/nexvary-license.json');
        $sigPath  = storage_path('app/nexvary-license.sig');

        if (! is_file($jsonPath) || ! is_file($sigPath)) {
            return $this->unavailable('license_not_installed');
        }

        $json    = file_get_contents($jsonPath);
        $rawSig  = file_get_contents($sigPath);
        if (! is_string($json) || ! is_string($rawSig)) {
            return $this->unavailable('license_unreadable');
        }

        $this->verifySignature($json, $rawSig);

        $payload = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($payload)) {
            return $this->unavailable('license_invalid_format');
        }

        $this->validatePayload($payload);

        $updatesUntil = \DateTimeImmutable::createFromFormat('Y-m-d', (string) ($payload['updates_until'] ?? ''));
        $supportUntil = \DateTimeImmutable::createFromFormat('Y-m-d', (string) ($payload['support_until'] ?? ''));
        $now          = new \DateTimeImmutable('today');

        return [
            'status'                    => 'active',
            'commercial_license_issued' => true,
            'core_available'            => true,
            'id'                        => (string) ($payload['id'] ?? ''),
            'product'                   => self::PRODUCT,
            'edition'                   => (string) ($payload['edition'] ?? 'starter'),
            'domain'                    => (string) ($payload['domain'] ?? ''),
            'activated_at'              => (string) ($payload['activated_at'] ?? ''),
            'updates_until'             => $updatesUntil ? $updatesUntil->format('Y-m-d') : '',
            'support_until'             => $supportUntil ? $supportUntil->format('Y-m-d') : '',
            'updates_active'            => $updatesUntil !== false && $updatesUntil >= $now,
            'support_active'            => $supportUntil !== false && $supportUntil >= $now,
            'allow_staging'             => (bool) ($payload['allow_staging'] ?? false),
            'key_id'                    => (string) ($payload['key_id'] ?? ''),
        ];
    }

    /** @throws \RuntimeException */
    private function verifySignature(string $json, string $rawSig): void
    {
        $publicKeyB64 = (string) config('white-label.license_public_key', '');
        $publicKey    = $publicKeyB64 !== '' ? base64_decode($publicKeyB64, true) : false;

        if (! function_exists('sodium_crypto_sign_verify_detached')
            || ! is_string($publicKey)
            || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new \RuntimeException('License verification key is not configured or Sodium extension is unavailable.');
        }

        $sig = base64_decode(strtr(trim($rawSig), '-_', '+/'), true);
        if (! is_string($sig) || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES) {
            throw new \RuntimeException('License signature has invalid format.');
        }

        if (! sodium_crypto_sign_verify_detached($sig, $json, $publicKey)) {
            throw new \RuntimeException('License signature verification failed — license may be tampered or expired.');
        }
    }

    /** @throws \RuntimeException */
    private function validatePayload(array $payload): void
    {
        if (($payload['product'] ?? '') !== self::PRODUCT) {
            throw new \RuntimeException('License is not issued for this product.');
        }

        if (! in_array($payload['edition'] ?? '', self::EDITIONS, true)) {
            throw new \RuntimeException('License edition is not recognized.');
        }

        $domain = strtolower(trim((string) ($payload['domain'] ?? '')));
        if ($domain === '') {
            throw new \RuntimeException('License has no domain binding.');
        }

        $configured   = strtolower((string) (parse_url((string) config('white-label.origin', config('app.url', '')), PHP_URL_HOST) ?? ''));
        $staging      = (bool) ($payload['allow_staging'] ?? false);

        if ($configured !== $domain && ! ($staging && str_ends_with($configured, '.'.$domain))) {
            throw new \RuntimeException("License is bound to '{$domain}', not '{$configured}'.");
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($payload['updates_until'] ?? ''))) {
            throw new \RuntimeException('License update entitlement date is missing or invalid.');
        }
    }

    private function unavailable(string $reason): array
    {
        return [
            'status'                    => $reason,
            'commercial_license_issued' => false,
            'core_available'            => true,
            'updates_active'            => false,
        ];
    }
}
