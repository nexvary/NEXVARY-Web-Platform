<?php

declare(strict_types=1);

namespace App\MailCenter\Delivery;

use Illuminate\Http\Client\Response;

final readonly class SendResult
{
    public function __construct(public DeliveryState $state, public int $retryAfter = 0) {}

    public static function fromUnacceptedResponse(Response $response): self
    {
        if ($response->status() === 429) {
            return self::rateLimited($response->header('Retry-After'));
        }

        // Only explicit request rejections can be retried after a fresh review.
        return new self(in_array($response->status(), [400, 401, 403, 404, 405, 413, 415, 422], true)
            ? DeliveryState::Failed : DeliveryState::Deferred);
    }

    public static function rateLimited(string $retryAfter): self
    {
        $header = trim($retryAfter);
        $seconds = ctype_digit($header) ? (int) $header : max(0, (strtotime($header) ?: 0) - now()->getTimestamp());

        return $seconds > 604800
            ? new self(DeliveryState::Deferred)
            : new self(DeliveryState::Queued, $seconds);
    }
}
