<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\MailCenter\Providers\Provider;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class InboxReader
{
    public function __construct(
        private readonly AccountAccess $access,
        private readonly ImapMailboxReader $imap,
        private readonly GraphInboxSync $graph,
        private readonly GmailInboxSync $gmail,
    ) {}

    public function sync(MailAccount $account): InboxBatch
    {
        if ($account->provider === 'custom') {
            return $this->imap->sync($account);
        }

        $token = $this->access->token($account);
        $client = Http::acceptJson()->withToken($token)->withoutRedirecting()->connectTimeout(3)->timeout(6);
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
