<?php

declare(strict_types=1);

namespace App\MailCenter\Providers;

use SensitiveParameter;

final readonly class OAuthMailbox
{
    public function __construct(
        public string $identifier,
        public string $address,
        #[SensitiveParameter]
        public array $credentials,
        public int $expiresIn,
    ) {}
}
