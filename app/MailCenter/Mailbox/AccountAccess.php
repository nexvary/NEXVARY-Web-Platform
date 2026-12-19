<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\MailCenter\Providers\Provider;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

final class AccountAccess
{
    public function token(MailAccount $account): string
    {
        if (! $account->enabled) {
            throw new ProviderAuthorizationFailed;
        }
        $token = $this->usableAccessToken($account);
        if ($token !== null) {
            return $token;
        }

        try {
            return Cache::lock('mail-account-refresh:'.$account->getKey(), 25)->block(5, function () use ($account): string {
                $mailbox = $account->fresh();
                if (! $mailbox?->enabled) {
                    throw new ProviderAuthorizationFailed;
                }
                $token = $this->usableAccessToken($mailbox);
                if ($token !== null) {
                    return $token;
                }

                $refreshToken = $mailbox->credentials['refresh_token'] ?? null;
                $provider = Provider::tryFrom($mailbox->provider)?->oauth();
                if (! $provider?->configured() || ! is_string($refreshToken) || $refreshToken === '') {
                    throw new ProviderAuthorizationFailed;
                }

                $encryptedBefore = $mailbox->getRawOriginal('credentials');
                $grant = $provider->refresh($refreshToken);
                $mailbox->credentials = $grant->credentials();
                $mailbox->access_expires_at = now()->addSeconds($grant->expiresIn);
                $updated = MailAccount::query()->whereKey($mailbox->getKey())->where('enabled', true)->where('credentials', $encryptedBefore)
                    ->update([
                        'credentials' => $mailbox->getAttributes()['credentials'],
                        'access_expires_at' => $mailbox->access_expires_at,
                    ]);
                if ($updated === 1) {
                    return $grant->accessToken;
                }

                $mailbox = $mailbox->fresh();
                $token = $mailbox?->enabled ? $this->usableAccessToken($mailbox) : null;

                return $token ?? throw new ProviderAuthorizationFailed;
            });
        } catch (LockTimeoutException) {
            throw new ProviderAuthorizationFailed;
        }
    }

    private function usableAccessToken(MailAccount $account): ?string
    {
        $token = $account->credentials['access_token'] ?? null;

        return $account->access_expires_at?->isFuture() && is_string($token) && $token !== '' && ! preg_match('/[\x00-\x20\x7f]/', $token)
            ? $token
            : null;
    }
}
