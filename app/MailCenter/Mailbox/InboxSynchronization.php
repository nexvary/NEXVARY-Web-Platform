<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use App\Models\MailMessage;
use Illuminate\Support\Facades\DB;

final class InboxSynchronization
{
    public function __construct(private readonly InboxReader $reader) {}

    public function sync(MailAccount $mailbox): string
    {
        try {
            $batch = $this->reader->sync($mailbox);
        } catch (ProviderAuthorizationFailed) {
            DB::transaction(function () use ($mailbox): void {
                $current = $this->lockUnchanged($mailbox);
                if ($current !== null) {
                    $current->sync_failed = true;
                    $current->save();
                }
            });

            return 'failed';
        }

        $saved = DB::transaction(function () use ($mailbox, $batch): bool {
            $locked = $this->lockUnchanged($mailbox);
            if ($locked === null) {
                return false;
            }
            if ($batch->resetInbox || ($batch->imapCursor !== null && $locked->imap_sync_cursor !== null
                && $locked->imap_sync_cursor['validity'] !== $batch->imapCursor['validity'])) {
                MailMessage::query()->where('mail_account_id', $locked->id)->delete();
            }
            if ($batch->removedIds !== []) {
                MailMessage::query()->where('mail_account_id', $locked->id)
                    ->whereIn('remote_id_hash', array_map(static fn (string $id): string => hash('sha256', $id), $batch->removedIds))
                    ->delete();
            }

            foreach ($batch->flagUpdates as $remoteId => $flags) {
                MailMessage::query()->where('mail_account_id', $locked->id)
                    ->where('remote_id_hash', hash('sha256', $remoteId))->update($flags);
            }

            foreach ($batch->messages as $message) {
                $thread = $message->threadId;
                $threadAttributes = $thread !== null && $thread !== '' && strlen($thread) <= 1024
                    ? ['thread_key' => hash('sha256', $thread)] : [];
                MailMessage::query()->updateOrCreate([
                    'mail_account_id' => $mailbox->id,
                    'remote_id_hash' => hash('sha256', $message->remoteId),
                ], [
                    'remote_id' => $message->remoteId,
                    'sender' => $message->sender,
                    'subject' => $message->subject,
                    'snippet' => $message->snippet,
                    'received_at' => $message->receivedAt,
                    'unread' => $message->unread,
                    ...($message->starred === null ? [] : ['starred' => $message->starred]),
                ] + $threadAttributes);
            }
            if ($batch->imapCursor !== null) {
                $locked->imap_sync_cursor = $batch->imapCursor;
            }
            if ($batch->graphCursor !== null) {
                $locked->graph_inbox_cursor = $batch->graphCursor;
            }
            if ($batch->gmailCursor !== null) {
                $locked->gmail_inbox_cursor = $batch->gmailCursor;
            }
            $locked->last_synced_at = now();
            $locked->sync_failed = false;
            $locked->save();

            return true;
        });

        return match (true) {
            ! $saved => 'changed',
            $batch->hasMore => 'more',
            default => 'succeeded',
        };

    }

    private function lockUnchanged(MailAccount $mailbox): ?MailAccount
    {
        $current = MailAccount::query()->whereKey($mailbox->id)
            ->where('user_id', $mailbox->user_id)->where('enabled', true)->lockForUpdate()->first();
        if (! $current || $current->mailbox_revision !== $mailbox->mailbox_revision
            || $current->graph_inbox_cursor !== $mailbox->graph_inbox_cursor
            || $current->gmail_inbox_cursor !== $mailbox->gmail_inbox_cursor
            || ($mailbox->provider === 'custom' && (
                $current->getRawOriginal('credentials') !== $mailbox->getRawOriginal('credentials')
                || $current->imap_sync_cursor !== $mailbox->imap_sync_cursor
            ))) {
            return null;
        }

        return $current;
    }
}
