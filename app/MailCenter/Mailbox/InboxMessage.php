<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use Carbon\CarbonImmutable;

final readonly class InboxMessage
{
    public function __construct(
        public string $remoteId,
        public string $sender,
        public string $subject,
        public string $snippet,
        public bool $unread,
        public CarbonImmutable $receivedAt,
        public ?string $threadId = null,
        public ?bool $starred = null,
    ) {}
}
