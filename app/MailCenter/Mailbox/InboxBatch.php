<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

final readonly class InboxBatch
{
    /**
     * @param  list<InboxMessage>  $messages
     * @param  array{validity: string, last: int}|null  $imapCursor
     * @param  list<string>  $removedIds
     * @param  array{start: string, page: ?string, pending: list<string>, end: string}|null  $gmailCursor
     */
    public function __construct(
        public array $messages,
        public ?array $imapCursor = null,
        public bool $hasMore = false,
        public ?string $graphCursor = null,
        public array $removedIds = [],
        public bool $resetInbox = false,
        public ?array $gmailCursor = null,
        public array $flagUpdates = [],
    ) {}
}
