<?php

declare(strict_types=1);

namespace App\MailCenter\Providers;

interface OAuthProvider
{
    public function configured(): bool;

    public function authorizationUrl(string $callback, string $state, string $challenge): string;

    public function exchange(string $callback, string $code, string $verifier): OAuthMailbox;
}
