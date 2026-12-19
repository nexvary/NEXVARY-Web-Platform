<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use App\Models\MailMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class InboxActions
{
    public function __construct(private readonly AccountAccess $access, private readonly ImapMailboxReader $imap) {}

    /** @return list<MessageAction> */
    public static function available(MailAccount $mailbox, MailMessage $message): array
    {
        if (! $mailbox->enabled || ! $message->remote_id || ! in_array($mailbox->provider, ['google', 'microsoft', 'custom'], true)) {
            return [];
        }

        return [
            $message->unread ? MessageAction::MarkRead : MessageAction::MarkUnread,
            $message->starred ? MessageAction::Unstar : MessageAction::Star,
            ...($mailbox->provider === 'custom' ? [] : [MessageAction::Archive, MessageAction::Spam, MessageAction::Trash]),
        ];
    }

    public function apply(MailAccount $mailbox, MailMessage $message, MessageAction $action): string
    {
        if (self::available($mailbox, $message) === []) {
            return 'failed';
        }

        return $this->applyToRemote($mailbox, $message->remote_id, $action);
    }

    public function applyToRemote(MailAccount $mailbox, string $remoteId, MessageAction $action): string
    {
        if (! $mailbox->enabled || ! in_array($mailbox->provider, ['google', 'microsoft', 'custom'], true)
            || ($mailbox->provider === 'custom' && $action->movesMessage())) {
            return 'failed';
        }
        $lock = Cache::lock('mailbox-action:'.$mailbox->id, 45);
        if (! $lock->get()) {
            return 'changed';
        }

        try {
            $this->provider($mailbox, $remoteId, $action);

            return DB::transaction(function () use ($mailbox, $remoteId, $action): string {
                $current = MailAccount::query()->where('user_id', $mailbox->user_id)->where('enabled', true)
                    ->where('provider', $mailbox->provider)->lockForUpdate()->find($mailbox->id);
                if (! $current || ($current->provider === 'custom' && $current->getRawOriginal('credentials') !== $mailbox->getRawOriginal('credentials'))) {
                    return 'changed';
                }
                $current->increment('mailbox_revision');
                $cached = MailMessage::query()->where('mail_account_id', $current->id)
                    ->where('remote_id_hash', hash('sha256', $remoteId))->first();
                if ($action->movesMessage()) {
                    $cached?->delete();
                } else {
                    $cached?->update($action->flags());
                }

                return 'succeeded';
            });
        } catch (ConnectionException|ProviderAuthorizationFailed) {
            return 'failed';
        } finally {
            $lock->release();
        }
    }

    private function provider(MailAccount $mailbox, string $remoteId, MessageAction $action): void
    {
        if ($mailbox->provider === 'custom') {
            $this->imap->setFlag($mailbox, $remoteId, $action);

            return;
        }
        if (! preg_match($mailbox->provider === 'google' ? '/^[A-Za-z0-9_-]{1,100}$/D' : '~^[A-Za-z0-9_+=/-]{1,512}$~D', $remoteId)) {
            throw new ProviderAuthorizationFailed;
        }
        $client = Http::acceptJson()->withToken($this->access->token($mailbox))->withoutRedirecting()->connectTimeout(3)->timeout(8)
            ->withOptions(['progress' => static function ($total, $downloaded): void {
                if ($total > 2_097_152 || $downloaded > 2_097_152) {
                    throw new ProviderAuthorizationFailed;
                }
            }]);
        if ($mailbox->provider === 'google') {
            $this->gmail($client, $remoteId, $action);
        } else {
            $this->graph($client, $remoteId, $action);
        }
    }

    private function gmail(PendingRequest $client, string $id, MessageAction $action): void
    {
        $url = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/'.rawurlencode($id);
        [$add, $remove] = match ($action) {
            MessageAction::MarkRead => [[], ['UNREAD']],
            MessageAction::MarkUnread => [['UNREAD'], []],
            MessageAction::Star => [['STARRED'], []],
            MessageAction::Unstar => [[], ['STARRED']],
            MessageAction::Archive => [[], ['INBOX']],
            MessageAction::Spam => [['SPAM'], ['INBOX']],
            MessageAction::Trash => [['TRASH'], []],
        };
        $response = $action === MessageAction::Trash
            ? $client->post($url.'/trash')
            : $client->post($url.'/modify', ['addLabelIds' => $add, 'removeLabelIds' => $remove]);
        $labels = $response->ok() && strlen($response->body()) <= 2_097_152 ? $response->json('labelIds') : null;
        if (! is_array($labels) || count($labels) !== count(array_filter($labels, is_string(...)))
            || $response->json('id') !== $id || array_diff($add, $labels) || array_intersect($remove, $labels)) {
            throw new ProviderAuthorizationFailed;
        }
    }

    private function graph(PendingRequest $client, string $id, MessageAction $action): void
    {
        $url = 'https://graph.microsoft.com/v1.0/me/messages/'.rawurlencode($id);
        $client->withHeaders(['Prefer' => 'IdType="ImmutableId"']);
        if ($action->movesMessage()) {
            $folder = match ($action) {
                MessageAction::Archive => 'archive',
                MessageAction::Spam => 'junkemail',
                MessageAction::Trash => 'deleteditems',
            };
            $response = $client->post($url.'/move', ['destinationId' => $folder]);
            if ($response->status() !== 201 || strlen($response->body()) > 2_097_152 || ! is_string($response->json('id')) || $response->json('id') === '') {
                throw new ProviderAuthorizationFailed;
            }

            return;
        }
        $flags = $action->flags();
        $values = isset($flags['unread'])
            ? ['isRead' => ! $flags['unread']]
            : ['flag' => ['flagStatus' => $flags['starred'] ? 'flagged' : 'notFlagged']];
        $response = $client->patch($url, $values);
        if (! $response->ok() || strlen($response->body()) > 2_097_152 || $response->json('id') !== $id
            || (isset($values['isRead']) ? $response->json('isRead') !== $values['isRead'] : $response->json('flag.flagStatus') !== $values['flag']['flagStatus'])) {
            throw new ProviderAuthorizationFailed;
        }
    }
}
