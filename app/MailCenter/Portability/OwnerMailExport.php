<?php

declare(strict_types=1);

namespace App\MailCenter\Portability;

use App\Models\MailAccount;
use App\Models\MailAttachment;
use App\Models\MailDraft;
use App\Models\MailIdentity;
use App\Models\MailLibraryItem;
use App\Models\MailMessage;
use Generator;

final class OwnerMailExport
{
    /** @return Generator<int, array<string, mixed>> */
    public function records(int $owner): Generator
    {
        $accounts = MailAccount::query()->where('user_id', $owner);
        $drafts = MailDraft::query()->where('user_id', $owner);

        // Select exportable attributes before loading each row so credentials and provider cursors stay in storage.
        $sections = [
            ['account', $accounts, ['id', 'provider', 'address', 'enabled', 'created_at']],
            ['identity', MailIdentity::forOwner($owner), ['id', 'mail_account_id', 'reply_account_id', 'label', 'display_name', 'signature', 'locale', 'active']],
            ['draft', $drafts, ['id', 'subject', 'body', 'body_format', 'recipients', 'recipient_groups', 'updated_at']],
            ['draft_attachment', MailAttachment::query()->whereIn('mail_draft_id', (clone $drafts)->select('id')),
                ['id', 'mail_draft_id', 'name', 'media_type', 'size', 'contents']],
            ['inbox_summary', MailMessage::query()->whereIn('mail_account_id', (clone $accounts)->select('id')),
                ['id', 'mail_account_id', 'sender', 'subject', 'snippet', 'received_at', 'unread']],
            ['contact', MailLibraryItem::forOwner($owner, 'contacts'), ['id', 'entry', 'suppressed']],
            ['template', MailLibraryItem::forOwner($owner, 'templates'), ['id', 'entry']],
        ];

        yield ['type' => 'header', 'format' => 'nexvary-mail-export', 'version' => 1];
        $count = 0;
        foreach ($sections as [$type, $query, $attributes]) {
            $batchSize = $type === 'draft_attachment' ? 10 : 100;
            foreach ($query->select($attributes)->lazyById($batchSize) as $row) {
                yield ['type' => $type, 'data' => $row->only($attributes)];
                $count++;
            }
        }
        yield ['type' => 'complete', 'records' => $count];
    }
}
