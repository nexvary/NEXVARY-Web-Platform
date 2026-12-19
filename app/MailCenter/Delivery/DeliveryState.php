<?php

declare(strict_types=1);

namespace App\MailCenter\Delivery;

enum DeliveryState: string
{
    case Queued = 'queued';
    case Sending = 'sending';
    case Accepted = 'accepted';
    case Deferred = 'deferred';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
}
