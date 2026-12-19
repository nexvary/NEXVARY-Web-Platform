<?php

declare(strict_types=1);

namespace App\MailCenter\Transport;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use SensitiveParameter;

final class ImapSession
{
    private int $nextTag = 1;

    /** @param resource $stream */
    private function __construct(private mixed $stream) {}

    public static function login(MailEndpointResolver $resolver, string $host, string $address, #[SensitiveParameter] string $password): self
    {
        if (preg_match('/[\x00\r\n]/', $address.$password)) {
            throw new ProviderAuthorizationFailed;
        }
        $ip = $resolver->resolve($host);
        $target = str_contains($ip, ':') ? '['.$ip.']' : $ip;
        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'peer_name' => $host,
            'SNI_enabled' => true,
            'crypto_method' => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT,
        ]]);
        $stream = @stream_socket_client('tls://'.$target.':993', $code, $error, 5, STREAM_CLIENT_CONNECT, $context);
        if (! is_resource($stream)) {
            throw new ProviderAuthorizationFailed;
        }
        stream_set_timeout($stream, 5);
        $session = new self($stream);
        try {
            $greeting = fgets($stream, 2049);
            if (! is_string($greeting) || ! str_starts_with(strtoupper($greeting), '* OK ')) {
                throw new ProviderAuthorizationFailed;
            }
            $quote = static fn (string $value): string => '"'.addcslashes($value, '\\\\"').'"';
            $session->command('LOGIN '.$quote($address).' '.$quote($password));

            return $session;
        } catch (ProviderAuthorizationFailed $failure) {
            $session->close();
            throw $failure;
        }
    }

    /** @return array{lines:list<string>,literals:list<string>} */
    public function command(#[SensitiveParameter] string $command): array
    {
        $tag = 'N'.$this->nextTag++;
        $wire = $tag.' '.$command."\r\n";
        if (@fwrite($this->stream, $wire) !== strlen($wire)) {
            throw new ProviderAuthorizationFailed;
        }

        $result = ['lines' => [], 'literals' => []];
        $budget = 32768;
        for ($rows = 0; $rows < 48; $rows++) {
            $line = @fgets($this->stream, 4097);
            if (! is_string($line) || ! str_ends_with($line, "\r\n") || ($budget -= strlen($line)) < 0) {
                throw new ProviderAuthorizationFailed;
            }
            if (preg_match('/^'.preg_quote($tag, '/').' (OK|NO|BAD)(?:\s|$)/i', $line, $parts)) {
                if (strtoupper($parts[1]) === 'OK') {
                    return $result;
                }

                throw new ProviderAuthorizationFailed;
            }
            $result['lines'][] = rtrim($line, "\r\n");
            if (preg_match('/\{(\d{1,7})\}\r\n$/D', $line, $literal)) {
                $length = (int) $literal[1];
                if (($budget -= $length) < 0) {
                    throw new ProviderAuthorizationFailed;
                }
                $value = $length === 0 ? '' : @stream_get_contents($this->stream, $length);
                if (! is_string($value) || strlen($value) !== $length) {
                    throw new ProviderAuthorizationFailed;
                }
                $result['literals'][] = $value;
            }
        }

        throw new ProviderAuthorizationFailed;
    }

    public function close(): void
    {
        if (is_resource($this->stream)) {
            @fwrite($this->stream, 'N'.$this->nextTag." LOGOUT\r\n");
            fclose($this->stream);
        }
    }
}
