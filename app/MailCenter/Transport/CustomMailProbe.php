<?php

declare(strict_types=1);

namespace App\MailCenter\Transport;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use SensitiveParameter;
use Throwable;

class CustomMailProbe
{
    public function __construct(
        private readonly MailEndpointResolver $resolver,
        private readonly SmtpSessionFactory $smtpSessions,
    ) {}

    public function verify(string $address, #[SensitiveParameter] array $settings): void
    {
        try {
            $smtp = $this->smtpSessions->make($address, $settings);
            $smtp->start();
            $smtp->stop();

            $imap = ImapSession::login($this->resolver, $settings['imap_host'], $address, $settings['imap_password']);
            $imap->close();
        } catch (Throwable) {
            throw new ProviderAuthorizationFailed;
        }
    }
}
