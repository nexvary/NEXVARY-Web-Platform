<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

enum MessageAction: string
{
    case MarkRead = 'read';
    case MarkUnread = 'unread';
    case Star = 'star';
    case Unstar = 'unstar';
    case Archive = 'archive';
    case Spam = 'spam';
    case Trash = 'trash';

    public function movesMessage(): bool
    {
        return in_array($this, [self::Archive, self::Spam, self::Trash], true);
    }

    /** @return array{unread: bool}|array{starred: bool}|array{} */
    public function flags(): array
    {
        return match ($this) {
            self::MarkRead => ['unread' => false],
            self::MarkUnread => ['unread' => true],
            self::Star => ['starred' => true],
            self::Unstar => ['starred' => false],
            default => [],
        };
    }
}
