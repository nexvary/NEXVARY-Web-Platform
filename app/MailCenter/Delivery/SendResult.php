<?php

declare(strict_types=1);

namespace App\MailCenter\Delivery;

final readonly class SendResult
{
    public function __construct(public DeliveryState $state, public int $retryAfter = 0) {}

    public static function rateLimited(string $retryAfter): self
    {
        $header = trim($retryAfter);
        $seconds = ctype_digit($header) ? (int) $header : max(0, (strtotime($header) ?: 0) - now()->getTimestamp());

        return $seconds > 604800
            ? new self(DeliveryState::Deferred)
            : new self(DeliveryState::Queued, $seconds);
    }
}
