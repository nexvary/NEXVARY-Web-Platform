<?php

declare(strict_types=1);

namespace App\MailCenter\Providers;

use SensitiveParameter;

final readonly class OAuthGrant
{
    public function __construct(
        #[SensitiveParameter]
        public string $accessToken,
        #[SensitiveParameter]
        private string $refreshToken,
        public int $expiresIn,
    ) {}

    /** @return array{access_token:string,refresh_token:string} */
    public function credentials(): array
    {
        return ['access_token' => $this->accessToken, 'refresh_token' => $this->refreshToken];
    }
}
