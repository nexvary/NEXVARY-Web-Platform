<?php

declare(strict_types=1);

namespace App\MailCenter\Composition;

use App\Models\MailDraft;
use App\Models\MailIdentity;

final class DraftPrivacy
{
    public function inspect(MailIdentity $identity, MailDraft $draft): array
    {
        $from = $identity->mailbox->address;
        $replyTo = $identity->replyMailbox?->address;
        $content = implode("\n", [$from, $replyTo, $identity->display_name, $identity->signature, $draft->subject, $draft->body]);
        preg_match_all('~https?://[^\s<>"\']+~iu', $content, $matches);
        $links = array_values(array_unique($matches[0]));

        return [
            'from' => $from,
            'displayName' => $identity->display_name,
            'replyTo' => $replyTo,
            'recipients' => $draft->recipients ?? [],
            'cc' => $draft->recipient_groups['cc'] ?? [],
            'bcc' => $draft->recipient_groups['bcc'] ?? [],
            'subject' => $draft->subject,
            'signature' => $identity->signature,
            'links' => $links,
            'flags' => [
                'platformReference' => stripos($content, 'nexvary') !== false,
                'credentials' => preg_match('~\b(?:api[_ -]?key|password|access[_ -]?token|private[_ -]?key)\s*[:=]\s*\S+~iu', $content) === 1,
            ],
        ];
    }
}
