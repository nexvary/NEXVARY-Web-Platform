<?php

declare(strict_types=1);

namespace App\MailCenter\Providers;

use SensitiveParameter;

final class GoogleOAuthProvider extends ConfiguredOAuthProvider
{
    protected function provider(): Provider
    {
        return Provider::Google;
    }

    protected function authorizeEndpoint(): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth';
    }

    protected function tokenEndpoint(): string
    {
        return 'https://oauth2.googleapis.com/token';
    }

    protected function scopes(): string
    {
        return 'openid email https://www.googleapis.com/auth/gmail.modify';
    }

    protected function authorizationOptions(): array
    {
        return ['access_type' => 'offline', 'prompt' => 'consent select_account'];
    }

    protected function mailbox(#[SensitiveParameter] string $accessToken): array
    {
        $identity = $this->profile('https://openidconnect.googleapis.com/v1/userinfo', $accessToken);
        $mailbox = $this->profile('https://gmail.googleapis.com/gmail/v1/users/me/profile', $accessToken);
        $address = $this->profileString($mailbox, 'emailAddress');
        if (($identity['email_verified'] ?? null) !== true || strcasecmp($address, $this->profileString($identity, 'email')) !== 0) {
            throw new ProviderAuthorizationFailed;
        }

        return [$this->profileString($identity, 'sub'), $address];
    }
}
