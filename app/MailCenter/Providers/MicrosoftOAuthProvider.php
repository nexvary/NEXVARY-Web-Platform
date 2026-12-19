<?php

declare(strict_types=1);

namespace App\MailCenter\Providers;

use SensitiveParameter;

final class MicrosoftOAuthProvider extends ConfiguredOAuthProvider
{
    protected function provider(): Provider
    {
        return Provider::Microsoft;
    }

    protected function authorizeEndpoint(): string
    {
        return 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize';
    }

    protected function tokenEndpoint(): string
    {
        return 'https://login.microsoftonline.com/common/oauth2/v2.0/token';
    }

    protected function scopes(): string
    {
        return 'offline_access User.Read Mail.ReadWrite Mail.Send';
    }

    protected function authorizationOptions(): array
    {
        return ['prompt' => 'select_account'];
    }

    protected function mailbox(#[SensitiveParameter] string $accessToken): array
    {
        $profile = $this->profile('https://graph.microsoft.com/v1.0/me?$select=id,mail', $accessToken);

        return [$this->profileString($profile, 'id'), $this->profileString($profile, 'mail')];
    }
}
