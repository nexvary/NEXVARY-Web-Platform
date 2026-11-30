<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\RateLimiter;
use Psr\Http\Message\ResponseInterface;

final class InboxRateLimit
{
    public function check(int $accountId): void
    {
        $remaining = RateLimiter::availableIn($this->key($accountId));
        if ($remaining > 0) {
            $this->reject($remaining);
        }
    }

    public function observe(int $accountId, ResponseInterface $response): ResponseInterface
    {
        if ($response->getStatusCode() !== 429) {
            return $response;
        }

        $header = trim($response->getHeaderLine('Retry-After'));
        $date = \DateTimeImmutable::createFromFormat(DATE_RFC7231, $header, new \DateTimeZone('GMT'));
        $seconds = ctype_digit($header) ? (int) $header : ($date ? $date->getTimestamp() - now()->getTimestamp() : 60);
        $seconds = max(1, min($seconds, 604800));
        RateLimiter::hit($this->key($accountId), $seconds);
        $this->reject(RateLimiter::availableIn($this->key($accountId)));
    }

    private function key(int $accountId): string
    {
        return 'mail-center-provider-sync:'.$accountId;
    }

    private function reject(int $seconds): never
    {
        throw new ThrottleRequestsException('The mailbox provider is rate limiting synchronization.', null, ['Retry-After' => max(1, $seconds)]);
    }
}
