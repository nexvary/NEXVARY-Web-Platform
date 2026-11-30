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
        $imapIp = $this->resolver->resolve($imapHost);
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
            $this->imapLogin($imapIp, $imapHost, $address, $settings['imap_password']);
        } catch (Throwable) {
            throw new ProviderAuthorizationFailed;
        }
    }

    private function imapLogin(string $ip, string $host, string $address, #[SensitiveParameter] string $credential): void
    {
        $target = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? '['.$ip.']' : $ip;
        $socket = @stream_socket_client('tls://'.$target.':993', $code, $error, 5, STREAM_CLIENT_CONNECT, stream_context_create($this->tlsOptions($host)));
        if (! is_resource($socket)) {
            throw new ProviderAuthorizationFailed;
        }

        try {
            stream_set_timeout($socket, 5);
            $greeting = fgets($socket, 4097);
            if (! is_string($greeting) || ! str_starts_with(strtoupper($greeting), '* OK ')) {
                throw new ProviderAuthorizationFailed;
            }

            $quote = static fn (string $value): string => '"'.addcslashes($value, '\\\\"').'"';
            $command = 'N1 LOGIN '.$quote($address).' '.$quote($credential)."\r\n";
            if (fwrite($socket, $command) !== strlen($command)) {
                throw new ProviderAuthorizationFailed;
            }
            for ($lines = 0; $lines < 8; $lines++) {
                $line = fgets($socket, 4097);
                if (! is_string($line) || str_starts_with(strtoupper($line), 'N1 NO ') || str_starts_with(strtoupper($line), 'N1 BAD ')) {
                    break;
                }
                if (str_starts_with(strtoupper($line), 'N1 OK ')) {
                    fwrite($socket, "N2 LOGOUT\r\n");

                    return;
                }
            }

            throw new ProviderAuthorizationFailed;
        } finally {
            fclose($socket);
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
