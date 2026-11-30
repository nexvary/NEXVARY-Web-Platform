<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Mailbox\InboxReader;
use App\MailCenter\Providers\Provider;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use App\Models\MailMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class InboxController
{
    public function index(Request $request): Response
    {
        $accounts = $this->accounts($request)->orderBy('id')->get(['id', 'address', 'enabled']);
        $accountId = $request->integer('account');
        abort_if($accountId && ! $accounts->contains('id', $accountId), 404);

        $messages = MailMessage::query()->whereIn('mail_account_id', $accountId ? [$accountId] : $accounts->modelKeys())
            ->latest('received_at')->orderByDesc('id')->simplePaginate(25)->withQueryString()
            ->through(fn (MailMessage $message): array => [
                'id' => $message->id,
                'accountId' => $message->mail_account_id,
                'url' => route('admin.mail-center.inbox.message', $message, absolute: false),
                'sender' => $message->sender,
                'subject' => $message->subject,
                'snippet' => $message->snippet,
                'receivedAt' => $message->received_at->toIso8601String(),
                'unread' => $message->unread,
            ]);

        return Inertia::render('admin/mail-center/inbox', [
            'accounts' => $accounts->map(fn (MailAccount $account): array => [
                'id' => $account->id,
                'address' => $account->address,
                'syncUrl' => $account->enabled ? route('admin.mail-center.inbox.sync', $account, absolute: false) : null,
            ]),
            'selected' => $accountId ?: null,
            'messages' => $messages,
            'syncResult' => $request->session()->get('mail.inbox.result'),
            'indexUrl' => route('admin.mail-center.inbox.index', absolute: false),
            'draftsUrl' => route('admin.mail-center.index', absolute: false),
            'accountsUrl' => route('admin.mail-center.accounts.index', absolute: false),
        ]);
    }

    public function sync(Request $request, InboxReader $reader, int $account): RedirectResponse
    {
        $mailbox = $this->accounts($request)->where('enabled', true)->findOrFail($account);

        try {
            $batch = $reader->sync($mailbox);
        } catch (ProviderAuthorizationFailed) {
            $current = MailAccount::query()->whereKey($mailbox->id)->where('enabled', true);
            if ($mailbox->provider === 'custom') {
                $current->where('credentials', $mailbox->getRawOriginal('credentials'));
            }
            $current->update(['sync_failed' => true]);

            return to_route('admin.mail-center.inbox.index', ['account' => $mailbox->id], 303)
                ->with('mail.inbox.result', 'failed');
        }

        $saved = DB::transaction(function () use ($mailbox, $batch): bool {
            $locked = MailAccount::query()->whereKey($mailbox->id)->where('enabled', true)->lockForUpdate()->first();
            if (! $locked || $locked->graph_inbox_cursor !== $mailbox->graph_inbox_cursor || ($mailbox->provider === 'custom' && (
                $locked->getRawOriginal('credentials') !== $mailbox->getRawOriginal('credentials')
                || $locked->imap_sync_cursor !== $mailbox->imap_sync_cursor
            ))) {
                return false;
            }
            if ($batch->imapCursor !== null && $locked->imap_sync_cursor !== null
                && $locked->imap_sync_cursor['validity'] !== $batch->imapCursor['validity']) {
                MailMessage::query()->where('mail_account_id', $locked->id)->delete();
            }

            if ($batch->resetGraphInbox) {
                MailMessage::query()->where('mail_account_id', $locked->id)->delete();
            }
            if ($batch->removedIds !== []) {
                MailMessage::query()->where('mail_account_id', $locked->id)
                    ->whereIn('remote_id_hash', array_map(static fn (string $id): string => hash('sha256', $id), $batch->removedIds))
                    ->delete();
            }

            foreach ($batch->messages as $message) {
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
                ]);
            }
            if ($batch->imapCursor !== null) {
                $locked->imap_sync_cursor = $batch->imapCursor;
            }
            if ($batch->graphCursor !== null) {
                $locked->graph_inbox_cursor = $batch->graphCursor;
            }
            $locked->last_synced_at = now();
            $locked->sync_failed = false;
            $locked->save();

            return true;
        });

        $status = match (true) {
            ! $saved => 'changed',
            $batch->hasMore => 'more',
            default => 'succeeded',
        };

        return to_route('admin.mail-center.inbox.index', ['account' => $mailbox->id], 303)
            ->with('mail.inbox.result', $status);
    }

    /** @return Builder<MailAccount> */
    private function accounts(Request $request): Builder
    {
        return MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())
            ->whereIn('provider', [Provider::Google->value, Provider::Microsoft->value, 'custom']);
    }
}
