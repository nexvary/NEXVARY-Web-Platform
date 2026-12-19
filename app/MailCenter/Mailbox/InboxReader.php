<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\MailCenter\Providers\Provider;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use App\Models\MailMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class InboxReader
{
    public function __construct(
        private readonly AccountAccess $access,
        private readonly ImapMailboxReader $imap,
        private readonly GraphInboxSync $graph,
        private readonly GmailInboxSync $gmail,
        private readonly InboxRateLimit $limit,
    ) {}

    public function sync(MailAccount $account): InboxBatch
    {
        if ($account->provider === 'custom') {
            $cached = MailMessage::query()->where('mail_account_id', $account->id)->latest('received_at')->latest('id')->limit(20)
                ->get(['remote_id'])->pluck('remote_id')->filter()->values()->all();

            return $this->imap->sync($account, $cached);
        }

        $this->limit->check($account->id);
        $token = $this->access->token($account);
        $client = Http::acceptJson()->withToken($token)->withoutRedirecting()->connectTimeout(3)->timeout(6)
            ->withResponseMiddleware(fn ($response) => $this->limit->observe($account->id, $response));
        try {
            return match (Provider::tryFrom($account->provider)) {
                Provider::Google => $this->gmail->read($client, $account->gmail_inbox_cursor),
                Provider::Microsoft => $this->graph->read($client, $account->graph_inbox_cursor),
                default => throw new ProviderAuthorizationFailed,
            };
        } catch (ConnectionException) {
            throw new ProviderAuthorizationFailed;
        }
    }
}
