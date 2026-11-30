<?php

declare(strict_types=1);

namespace App\MailCenter\Providers;

enum Provider: string
{
    case Google = 'google';
    case Microsoft = 'microsoft';

    public function oauth(): OAuthProvider
    {
        return match ($this) {
            self::Google => new GoogleOAuthProvider,
            self::Microsoft => new MicrosoftOAuthProvider,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Google => 'Gmail / Google Workspace',
            self::Microsoft => 'Outlook / Microsoft 365',
        };
    }
}
