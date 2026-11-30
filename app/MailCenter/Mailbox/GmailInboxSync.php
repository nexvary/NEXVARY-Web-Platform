<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

final class GmailInboxSync
{
    private const BASE = 'https://gmail.googleapis.com/gmail/v1/users/me';

    private const BATCH_SIZE = 5;

    private const MAX_RESPONSE = 1_048_576;

    public function read(PendingRequest $client, ?array $cursor): InboxBatch
    {
        $client->withOptions(['progress' => static function ($total, $received): void {
            if ($total > self::MAX_RESPONSE || $received > self::MAX_RESPONSE) {
                throw new ProviderAuthorizationFailed;
            }
        }]);
        if ($cursor === null) {
            return $this->initial($client);
        }
        if ($cursor['pending'] !== []) {
            return $this->apply($client, $cursor);
        }

        $query = ['startHistoryId' => $cursor['start'], 'maxResults' => 10];
        if ($cursor['page'] !== null) {
            $query['pageToken'] = $cursor['page'];
        }
        $response = $client->get(self::BASE.'/history', $query);
        if ($response->notFound()) {
            return $this->initial($client, true);
        }
        $data = $this->json($response);
        $next = $data['nextPageToken'] ?? null;
        if ($next !== null && (! is_string($next) || ! preg_match('~^[A-Za-z0-9_+/.=%-]{1,2048}$~D', $next))) {
            throw new ProviderAuthorizationFailed;
        }
        $pending = [];
        $records = $data['history'] ?? [];
        if (! is_array($records) || ! array_is_list($records)) {
            throw new ProviderAuthorizationFailed;
        }
        foreach ($records as $record) {
            if (! is_array($record)) {
                throw new ProviderAuthorizationFailed;
            }
            foreach (['messagesAdded', 'messagesDeleted', 'labelsAdded', 'labelsRemoved'] as $kind) {
                $events = $record[$kind] ?? [];
                if (! is_array($events) || ! array_is_list($events)) {
                    throw new ProviderAuthorizationFailed;
                }
                foreach ($events as $event) {
                    $id = $event['message']['id'] ?? null;
                    if (! $this->validId($id)) {
                        throw new ProviderAuthorizationFailed;
                    }
                    $pending[$id] = $id;
                    if (count($pending) > 1024) {
                        throw new ProviderAuthorizationFailed;
                    }
                }
            }
        }

        return $this->apply($client, [
            'start' => $cursor['start'],
            'page' => $next,
            'pending' => array_values($pending),
            'end' => $this->historyId($data['historyId'] ?? null),
        ]);
    }

    private function initial(PendingRequest $client, bool $reset = false): InboxBatch
    {
        // Take the history reference first so changes occurring during the snapshot are revisited.
        $profile = $this->json($client->get(self::BASE.'/profile', ['fields' => 'historyId']));
        $start = $this->historyId($profile['historyId'] ?? null);
        $list = $this->json($client->get(self::BASE.'/messages', ['labelIds' => 'INBOX', 'maxResults' => self::BATCH_SIZE]));
        $messages = [];
        foreach (array_slice((array) ($list['messages'] ?? []), 0, self::BATCH_SIZE) as $item) {
            $id = $item['id'] ?? null;
            if ($this->validId($id) && ($message = $this->summary($client, $id)) !== null) {
                $messages[] = $message;
            }
        }

        return new InboxBatch($messages, gmailCursor: $this->checkpoint($start), resetInbox: $reset);
    }

    private function apply(PendingRequest $client, array $cursor): InboxBatch
    {
        $ids = array_splice($cursor['pending'], 0, self::BATCH_SIZE);
        $messages = [];
        $removed = [];
        foreach ($ids as $id) {
            $message = $this->summary($client, $id);
            if ($message === null) {
                $removed[] = $id;
            } else {
                $messages[] = $message;
            }
        }
        $hasMore = $cursor['pending'] !== [] || $cursor['page'] !== null;

        return new InboxBatch(
            $messages,
            hasMore: $hasMore,
            removedIds: $removed,
            gmailCursor: $hasMore ? $cursor : $this->checkpoint($cursor['end']),
        );
    }

    public function summary(PendingRequest $client, string $id, string $folder = 'INBOX'): ?InboxMessage
    {
        if (! $this->validId($id)) {
            throw new ProviderAuthorizationFailed;
        }
        $response = $client->get(self::BASE.'/messages/'.$id, ['format' => 'metadata']);
        if ($response->notFound()) {
            return null;
        }
        $details = $this->json($response);
        $labels = $details['labelIds'] ?? null;
        if (! is_array($labels)) {
            throw new ProviderAuthorizationFailed;
        }
        $inFolder = match ($folder) {
            '@archive' => array_intersect(['INBOX', 'SPAM', 'TRASH', 'DRAFT'], $labels) === [],
            'SPAM', 'TRASH' => in_array($folder, $labels, true),
            default => in_array($folder, $labels, true) && array_intersect(['SPAM', 'TRASH'], $labels) === [],
        };
        if (! $inFolder) {
            return null;
        }
        $timestamp = (string) ($details['internalDate'] ?? '');
        if (! preg_match('/^\d{1,13}$/D', $timestamp)) {
            throw new ProviderAuthorizationFailed;
        }
        $headers = [];
        foreach ($details['payload']['headers'] ?? [] as $field) {
            if (is_string($field['name'] ?? null) && is_string($field['value'] ?? null)) {
                $headers[strtolower($field['name'])] ??= mb_substr($field['value'], 0, 512);
            }
        }

        return new InboxMessage(
            $id,
            $headers['from'] ?? '',
            $headers['subject'] ?? '',
            is_string($details['snippet'] ?? null) ? mb_substr($details['snippet'], 0, 1024) : '',
            in_array('UNREAD', $labels, true),
            CarbonImmutable::createFromTimestampMs($timestamp, 'UTC'),
            is_string($details['threadId'] ?? null) ? $details['threadId'] : null,
            in_array('STARRED', $labels, true),
        );
    }

    private function validId(mixed $id): bool
    {
        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $id);
    }

    private function historyId(mixed $id): string
    {
        if (! is_string($id) || ! preg_match('/^[1-9][0-9]{0,29}$/D', $id)) {
            throw new ProviderAuthorizationFailed;
        }

        return $id;
    }

    private function checkpoint(string $id): array
    {
        return ['start' => $id, 'page' => null, 'pending' => [], 'end' => $id];
    }

    private function json(Response $response): array
    {
        $data = $response->ok() && strlen($response->body()) <= self::MAX_RESPONSE ? $response->json() : null;
        if (! is_array($data)) {
            throw new ProviderAuthorizationFailed;
        }

        return $data;
    }
}
