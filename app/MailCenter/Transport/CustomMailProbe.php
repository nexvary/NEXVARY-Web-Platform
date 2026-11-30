<?php

declare(strict_types=1);

namespace App\MailCenter\Transport;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use SensitiveParameter;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Throwable;

class CustomMailProbe
{
    public function __construct(private readonly MailEndpointResolver $resolver) {}

    public function verify(string $address, #[SensitiveParameter] array $settings): void
    {
        $smtpHost = $settings['smtp_host'];
        $imapHost = $settings['imap_host'];
        $smtpIp = $this->resolver->resolve($smtpHost);
        $smtpPort = (int) $settings['smtp_port'];
        if (! in_array($smtpPort, [465, 587], true)
            || preg_match('/[\x00\r\n]/', $address.$settings['imap_password'].$settings['smtp_password'])) {
            throw new ProviderAuthorizationFailed;
        }

        try {
            $stream = (new SocketStream)->setTimeout(5)->setStreamOptions($this->tlsOptions($smtpHost));
            $target = str_contains($smtpIp, ':') ? '['.$smtpIp.']' : $smtpIp;
            $smtp = (new AuthenticatedSmtpTransport($target, $smtpPort, $smtpPort === 465, stream: $stream))
                ->setRequireTls(true)
                ->setUsername($address)
                ->setPassword($settings['smtp_password']);
            $smtp->start();
            $smtp->stop();
            $imap = ImapSession::login($this->resolver, $imapHost, $address, $settings['imap_password']);
            $imap->close();
        } catch (Throwable) {
            throw new ProviderAuthorizationFailed;
        }
    }

    private function tlsOptions(string $host): array
    {
        return ['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'peer_name' => $host,
            'SNI_enabled' => true,
            'crypto_method' => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT,
        ]];
    }
}
