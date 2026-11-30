<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

final class GraphInboxSync
{
    private const MESSAGES = 'https://graph.microsoft.com/v1.0/me/messages';

    private const DELTA = 'https://graph.microsoft.com/v1.0/me/mailFolders/inbox/messages/delta';

    private const FIELDS = 'id,from,subject,bodyPreview,isRead,receivedDateTime,conversationId,flag';

    private const PAGE_SIZE = 25;

    public function read(PendingRequest $client, ?string $cursor): InboxBatch
    {
        $client->withHeaders(['Prefer' => 'IdType="ImmutableId", odata.maxpagesize='.self::PAGE_SIZE])
            ->withOptions(['progress' => static function ($total, $received): void {
                if ($total > 1_048_576 || $received > 1_048_576) {
                    throw new ProviderAuthorizationFailed;
                }
            }]);

        $deadline = hrtime(true) + 35_000_000_000;
        $reset = false;
        $response = $cursor === null ? $this->initial($client) : $client->get($this->continuation($cursor));
        if ($cursor !== null && $response->status() === 410) {
            $response = $this->initial($client);
            $reset = true;
        }

        $data = $response->ok() && strlen($response->body()) <= 1_048_576 ? $response->json() : null;
        $items = $data['value'] ?? null;
        if (! is_array($items) || ! array_is_list($items) || count($items) > self::PAGE_SIZE) {
            throw new ProviderAuthorizationFailed;
        }
        $next = $data['@odata.nextLink'] ?? null;
        $delta = $data['@odata.deltaLink'] ?? null;
        if (($next === null) === ($delta === null)) {
            throw new ProviderAuthorizationFailed;
        }
        $link = $this->continuation($next ?? $delta);

        // The last event for an ID within a page takes precedence.
        $messages = [];
        $removed = [];
        foreach ($items as $item) {
            $id = is_array($item) ? ($item['id'] ?? null) : null;
            if (! is_string($id) || ! preg_match('~^[A-Za-z0-9_/+=-]{1,1024}$~D', $id)) {
                throw new ProviderAuthorizationFailed;
            }
            unset($messages[$id], $removed[$id]);
            if (isset($item['@removed'])) {
                $removed[$id] = $id;

                continue;
            }
            if (! isset($item['receivedDateTime'])) {
                if (hrtime(true) >= $deadline) {
                    throw new ProviderAuthorizationFailed;
                }
                $details = $client->get(self::MESSAGES.'/'.rawurlencode($id), ['$select' => self::FIELDS]);
                if ($details->notFound()) {
                    $removed[$id] = $id;

                    continue;
                }
                $item = $details->ok() && strlen($details->body()) <= 1_048_576 ? $details->json() : null;
                if (! is_array($item) || ($item['id'] ?? null) !== $id) {
                    throw new ProviderAuthorizationFailed;
                }
            }

            $messages[$id] = $this->summary($id, $item);
        }

        return new InboxBatch(
            array_values($messages),
            hasMore: $next !== null,
            graphCursor: $link,
            removedIds: array_values($removed),
            resetInbox: $reset,
        );
    }

    private function initial(PendingRequest $client): Response
    {
        return $client->get(self::DELTA, ['$select' => self::FIELDS, '$orderby' => 'receivedDateTime desc']);
    }

    private function continuation(mixed $link): string
    {
        if (! is_string($link) || strlen($link) > 8192
            || ! preg_match('~^https://graph\.microsoft\.com/v1\.0/me/mailfolders(?:/(?:[A-Za-z0-9_+=-]|%2B|%3D)+|\(\x27(?:[A-Za-z0-9_+=-]|%2B|%3D)+\x27\))/messages/delta\?\$(?:skip|delta)token=[A-Za-z0-9_%+/=.-]+$~iD', $link)) {
            throw new ProviderAuthorizationFailed;
        }

        return $link;
    }

    private function summary(string $id, array $item): InboxMessage
    {
        $received = $item['receivedDateTime'] ?? null;
        if (! is_string($received) || ! preg_match('/^\d{4}-\d{2}-\d{2}T[\d:.]+(?:Z|[+-]\d{2}:\d{2})$/D', $received)
            || ($timestamp = strtotime($received)) === false || ! is_bool($item['isRead'] ?? null)) {
            throw new ProviderAuthorizationFailed;
        }

        return new InboxMessage(
            $id,
            $this->text($item['from']['emailAddress']['address'] ?? null),
            $this->text($item['subject'] ?? null),
            $this->text($item['bodyPreview'] ?? null),
            ! $item['isRead'],
            CarbonImmutable::createFromTimestamp($timestamp, 'UTC'),
            is_string($item['conversationId'] ?? null) ? $item['conversationId'] : null,
            isset($item['flag']['flagStatus']) ? $item['flag']['flagStatus'] === 'flagged' : null,
        );
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? mb_substr($value, 0, 1024) : '';
    }
}
