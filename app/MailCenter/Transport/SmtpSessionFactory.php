<?php

declare(strict_types=1);

namespace App\MailCenter\Transport;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use SensitiveParameter;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;

final class SmtpSessionFactory
{
    public function __construct(private readonly MailEndpointResolver $resolver) {}

    public function make(string $address, #[SensitiveParameter] array $settings): AuthenticatedSmtpTransport
    {
        $host = $settings['smtp_host'] ?? null;
        $password = $settings['smtp_password'] ?? null;
        $port = (int) ($settings['smtp_port'] ?? 0);
        if (! is_string($host) || ! is_string($password) || $password === ''
            || ! in_array($port, [465, 587], true) || preg_match('/[\x00\r\n]/', $address.$password)) {
            throw new ProviderAuthorizationFailed;
        }

        $ip = $this->resolver->resolve($host);
        $target = str_contains($ip, ':') ? '['.$ip.']' : $ip;
        $stream = (new SocketStream)->setTimeout(5)->setStreamOptions(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'peer_name' => $host,
            'SNI_enabled' => true,
            'crypto_method' => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT,
        ]]);

        return (new AuthenticatedSmtpTransport($target, $port, $port === 465, stream: $stream))
            ->setRequireTls(true)
            ->setUsername($address)
            ->setPassword($password);
    }
}
