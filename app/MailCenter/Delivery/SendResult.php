<?php

declare(strict_types=1);

namespace App\MailCenter\Delivery;

final readonly class SendResult
{
    public function __construct(public DeliveryState $state, public int $retryAfter = 0) {}
}
