<?php

declare(strict_types=1);

namespace App\MailCenter\Providers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use SensitiveParameter;

final class AccountRevoker
{
    public function revoke(string $provider, #[SensitiveParameter] array $credentials): string
    {
        if ($provider === Provider::Microsoft->value) {
            return 'microsoft_manual_revoke';
        }
        if ($provider === PostmarkServer::PROVIDER) {
            return 'postmark_manual_revoke';
        }
        if ($provider !== Provider::Google->value) {
            return 'disconnected';
        }
        $token = $credentials['refresh_token'] ?? $credentials['access_token'] ?? null;
        if (! is_string($token) || blank($token)) {
            return 'revoke_unverified';
        }

        try {
            $revoked = Http::asForm()->withoutRedirecting()->connectTimeout(5)->timeout(10)
                ->post('https://oauth2.googleapis.com/revoke', ['token' => $token])->ok();
        } catch (ConnectionException) {
            $revoked = false;
        }

        return $revoked ? 'revoked' : 'revoke_unverified';
    }
}
