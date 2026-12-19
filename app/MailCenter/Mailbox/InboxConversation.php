<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\Models\MailMessage;
use Illuminate\Database\Eloquent\Collection;

final class InboxConversation
{
    /** @return Collection<int, MailMessage> */
    public function relatedTo(MailMessage $message): Collection
    {
        if ($message->thread_key === null) {
            return new Collection;
        }

        return MailMessage::query()
            ->where('mail_account_id', $message->mail_account_id)
            ->where('thread_key', $message->thread_key)
            ->whereKeyNot($message->getKey())
            ->latest('received_at')->latest('id')->limit(20)
            ->get(['id', 'subject', 'sender', 'received_at'])
            ->reverse()->values();
    }
}
