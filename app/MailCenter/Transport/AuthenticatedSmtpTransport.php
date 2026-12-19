<?php

declare(strict_types=1);

namespace App\MailCenter\Transport;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

final class AuthenticatedSmtpTransport extends EsmtpTransport
{
    public function start(): void
    {
        parent::start();

        if (($this->getCapabilities()['AUTH'] ?? []) === []) {
            $this->stop();

            throw new ProviderAuthorizationFailed;
        }
    }
}
