<?php

declare(strict_types=1);

namespace App\MailCenter\Database;

use Illuminate\Support\Facades\Schema;

final class MailSchema
{
    public const MIGRATIONS = 'app/MailCenter/Database/Migrations';

    public static function ready(): bool
    {
        return Schema::hasColumns('mail_drafts', ['id', 'user_id', 'recipients', 'recipient_groups', 'subject', 'body', 'body_format', 'reply_context', 'updated_at'])
            && Schema::hasColumns('mail_accounts', ['id', 'user_id', 'provider', 'remote_id_hash', 'address', 'credentials', 'access_expires_at', 'enabled', 'smtp_verified_at', 'imap_sync_cursor', 'last_synced_at', 'sync_failed', 'graph_inbox_cursor', 'gmail_inbox_cursor', 'mailbox_revision'])
            && Schema::hasColumns('mail_account_preferences', ['user_id', 'mail_account_id'])
            && Schema::hasColumns('mail_identities', ['id', 'mail_account_id', 'reply_account_id', 'label', 'signature', 'locale', 'active'])
            && Schema::hasColumns('mail_messages', ['id', 'mail_account_id', 'remote_id_hash', 'remote_id', 'sender', 'subject', 'snippet', 'received_at', 'unread', 'starred', 'thread_key'])
            && Schema::hasColumns('mail_deliveries', ['id', 'mail_account_id', 'draft_id', 'message', 'state', 'attempts', 'dispatch_at'])
            && Schema::hasColumns('mail_attachments', ['id', 'mail_draft_id', 'name', 'media_type', 'size', 'contents'])
            && Schema::hasColumns('mail_library_items', ['id', 'user_id', 'kind', 'fingerprint', 'suppressed', 'entry']);
    }
}
