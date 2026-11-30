<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\MailCenter\Providers\Provider;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class InboxReader
{
    private const GMAIL_MESSAGES = 'https://gmail.googleapis.com/gmail/v1/users/me/messages';

    private const GRAPH_INBOX = 'https://graph.microsoft.com/v1.0/me/mailFolders/inbox/messages';

    public function __construct(
        private readonly AccountAccess $access,
        private readonly ImapMailboxReader $imap,
    ) {}

    /** @return list<InboxMessage> */
    public function latest(MailAccount $account): array
    {
        if ($account->provider === 'custom') {
            return $this->imap->latest($account);
        }

        $token = $this->access->token($account);
        $client = Http::acceptJson()->withToken($token)->withoutRedirecting()->connectTimeout(3)->timeout(6);
        try {
            return match (Provider::tryFrom($account->provider)) {
                Provider::Google => $this->gmail($client),
                Provider::Microsoft => $this->graph($client),
                default => throw new ProviderAuthorizationFailed,
            };
        } catch (ConnectionException) {
            throw new ProviderAuthorizationFailed;
        }
    }

    /** @return list<InboxMessage> */
    private function gmail(PendingRequest $client): array
    {
        $messages = $this->json($client, self::GMAIL_MESSAGES, ['labelIds' => 'INBOX', 'maxResults' => 5]);
        $results = [];
        foreach (array_slice((array) ($messages['messages'] ?? []), 0, 5) as $message) {
            $id = $message['id'] ?? null;
            if (! is_string($id) || ! preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $id)) {
                continue;
            }

            $details = $this->json($client, self::GMAIL_MESSAGES.'/'.$id, ['format' => 'metadata']);
            $headers = [];
            foreach ($details['payload']['headers'] ?? [] as $field) {
                if (is_string($field['name'] ?? null) && is_string($field['value'] ?? null)) {
                    $headers[strtolower($field['name'])] ??= $field['value'];
                }
            }
            $timestamp = (string) ($details['internalDate'] ?? '');
            if (! preg_match('/^\d{1,13}$/D', $timestamp)) {
                continue;
            }
            $results[] = new InboxMessage(
                $id,
                mb_substr($headers['from'] ?? '', 0, 512),
                mb_substr($headers['subject'] ?? '', 0, 512),
                $this->text($details['snippet'] ?? ''),
                in_array('UNREAD', (array) ($details['labelIds'] ?? []), true),
                CarbonImmutable::createFromTimestampMs($timestamp, 'UTC'),
            );
        }

        return $results;
    }

    /** @return list<InboxMessage> */
    private function graph(PendingRequest $client): array
    {
        $client = $client->withHeaders(['Prefer' => 'IdType="ImmutableId"']);
        $data = $this->json($client, self::GRAPH_INBOX, [
            '$top' => 25,
            '$select' => 'id,from,subject,bodyPreview,isRead,receivedDateTime',
            '$orderby' => 'receivedDateTime desc',
        ]);

        $results = [];
        foreach (array_slice((array) ($data['value'] ?? []), 0, 25) as $message) {
            $id = $message['id'] ?? null;
            $received = $message['receivedDateTime'] ?? null;
            if (! is_string($id) || $id === '' || strlen($id) > 1024 || ! is_string($received)
                || ! preg_match('/^\d{4}-\d{2}-\d{2}T[\d:.]+(?:Z|[+-]\d{2}:\d{2})$/D', $received)) {
                continue;
            }
            $stamp = strtotime($received);
            if ($stamp === false) {
                continue;
            }
            $date = CarbonImmutable::createFromTimestamp($stamp, 'UTC');
            $address = $message['from']['emailAddress']['address'] ?? '';
            $results[] = new InboxMessage(
                $id,
                $this->text($address),
                $this->text($message['subject'] ?? ''),
                $this->text($message['bodyPreview'] ?? ''),
                ($message['isRead'] ?? null) === false,
                $date,
            );
        }

        return $results;
    }

    private function json(PendingRequest $client, string $url, array $query): array
    {
        $response = $client->get($url, $query);
        $data = $response->successful() ? $response->json() : null;
        if (! is_array($data)) {
            throw new ProviderAuthorizationFailed;
        }

        return $data;
    }

    private function text(mixed $input): string
    {
        return is_string($input) ? mb_substr($input, 0, 1024) : '';
    }
}
