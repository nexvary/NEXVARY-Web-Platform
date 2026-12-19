<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class FolderDirectory
{
    private const MAX_BODY = 524_288;

    private const MAX_FOLDERS = 50;

    private const GMAIL = 'https://gmail.googleapis.com/gmail/v1/users/me';

    private const GRAPH = 'https://graph.microsoft.com/v1.0/me/mailFolders';

    public function __construct(
        private readonly AccountAccess $access,
        private readonly ImapMailboxReader $imap,
        private readonly GmailInboxSync $gmail,
        private readonly GraphInboxSync $graph,
    ) {}

    public function read(MailAccount $account, ?string $parent = null, ?string $cursor = null): array
    {
        if ($account->provider === 'custom') {
            return ['folders' => $this->imap->folders($account, $parent ?? ''), 'limited' => false];
        }

        [$url, $query, $rows, $name] = match ($account->provider) {
            'google' => [self::GMAIL.'/labels', ['fields' => 'labels(id,name)'], 'labels', 'name'],
            'microsoft' => [self::GRAPH.($parent === null ? '' : '/'.$this->graphId($parent).'/childFolders'), [
                '$select' => 'id,displayName,childFolderCount,unreadItemCount',
                '$top' => self::MAX_FOLDERS,
            ], 'value', 'displayName'],
            default => throw new ProviderAuthorizationFailed,
        };
        $data = $this->get($this->client($account), $url, $cursor === null ? $query : $cursor);
        if (! is_array($data[$rows] ?? null)) {
            throw new ProviderAuthorizationFailed;
        }

        $folders = [];
        $entries = array_slice($data[$rows], 0, self::MAX_FOLDERS);
        if ($account->provider === 'google') {
            foreach (array_slice($data[$rows], self::MAX_FOLDERS) as $entry) {
                if (in_array($entry['id'] ?? null, ['INBOX', 'SENT', 'SPAM', 'TRASH'], true)) {
                    $entries[] = $entry;
                }
            }
        }
        foreach ($entries as $entry) {
            $value = is_array($entry) ? ($entry[$name] ?? null) : null;
            $id = $entry['id'] ?? null;
            if (! is_string($value) || trim($value) === '' || ! is_string($id)
                || ! preg_match('~^[A-Za-z0-9_+=/-]{1,512}$~D', $id)) {
                continue;
            }
            $count = $entry['unreadItemCount'] ?? null;
            $hasChildren = is_int($entry['childFolderCount'] ?? null) && $entry['childFolderCount'] > 0;
            $folders[] = [
                'id' => $id,
                'name' => mb_substr($value, 0, 255),
                'unread' => is_int($count) && $count >= 0 ? $count : null,
                'hasChildren' => $hasChildren,
                'children' => $hasChildren ? $id : null,
                'open' => true,
            ];
        }
        if ($account->provider === 'google') {
            $folders[] = ['id' => '@archive', 'name' => __('mail_center.folder_archive'), 'unread' => null, 'hasChildren' => false, 'children' => null, 'open' => true];
        }

        $next = $account->provider === 'microsoft' ? $this->graphCursor($data['@odata.nextLink'] ?? null, $url) : null;

        return [
            'folders' => $folders,
            'limited' => count($data[$rows]) > count($entries) || isset($data['@odata.nextLink']),
            'next' => $next === $cursor ? null : $next,
        ];
    }

    /** @return array{messages: list<InboxMessage>, limited: bool, next?: ?string} */
    public function messages(MailAccount $account, string $folder, ?string $cursor = null): array
    {
        if ($account->provider === 'custom') {
            return $this->imap->folderMessages($account, $folder);
        }
        $client = $this->client($account);
        $messages = [];
        try {
            if ($account->provider === 'google') {
                if ($folder !== '@archive' && ! preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $folder)) {
                    throw new ProviderAuthorizationFailed;
                }
                $filter = $folder === '@archive'
                    ? ['q' => '-in:inbox -in:spam -in:trash -in:drafts']
                    : ['labelIds' => $folder, ...(in_array($folder, ['TRASH', 'SPAM'], true) ? ['includeSpamTrash' => 'true'] : [])];
                $page = $this->get($client, self::GMAIL.'/messages', $filter + ['maxResults' => 5]
                    + ($cursor === null ? [] : ['pageToken' => $cursor]));
                $entries = $page['messages'] ?? [];
                if (! is_array($entries)) {
                    throw new ProviderAuthorizationFailed;
                }
                foreach (array_slice($entries, 0, 5) as $entry) {
                    $id = $entry['id'] ?? null;
                    if (is_string($id) && ($summary = $this->gmail->summary($client, $id, $folder)) !== null) {
                        $messages[] = $summary;
                    }
                }

                $next = $page['nextPageToken'] ?? null;

                return [
                    'messages' => $messages,
                    'limited' => $next !== null || count($entries) > 5,
                    'next' => is_string($next) && $next !== $cursor && strlen($next) <= 2048 && preg_match('/^[\x21-\x7e]+$/D', $next) ? $next : null,
                ];
            }
            if ($account->provider !== 'microsoft') {
                throw new ProviderAuthorizationFailed;
            }
            $url = self::GRAPH.'/'.$this->graphId($folder).'/messages';
            $page = $this->get($client, $url, $cursor === null ? [
                '$select' => GraphInboxSync::FIELDS,
                '$orderby' => 'receivedDateTime desc',
                '$top' => 20,
            ] : $cursor);
            if (! is_array($page['value'] ?? null)) {
                throw new ProviderAuthorizationFailed;
            }
            foreach (array_slice($page['value'], 0, 20) as $entry) {
                $id = $entry['id'] ?? null;
                if (is_string($id) && preg_match('~^[A-Za-z0-9_+=/-]{1,512}$~D', $id)) {
                    $messages[] = $this->graph->summary($id, $entry);
                }
            }

            $next = $this->graphCursor($page['@odata.nextLink'] ?? null, $url);

            return [
                'messages' => $messages,
                'limited' => isset($page['@odata.nextLink']) || count($page['value']) > 20,
                'next' => $next === $cursor ? null : $next,
            ];
        } catch (ConnectionException) {
            throw new ProviderAuthorizationFailed;
        }
    }

    public function create(MailAccount $account, string $name, ?string $parent = null): void
    {
        if ($parent !== null && $account->provider !== 'microsoft') {
            throw new ProviderAuthorizationFailed;
        }
        if ($account->provider === 'custom') {
            $this->imap->createFolder($account, $name);

            return;
        }
        [$url, $body, $status] = match ($account->provider) {
            'google' => [self::GMAIL.'/labels', ['name' => $name], 200],
            'microsoft' => [self::GRAPH.($parent === null ? '' : '/'.$this->graphId($parent).'/childFolders'), ['displayName' => $name], 201],
            default => throw new ProviderAuthorizationFailed,
        };
        try {
            $response = $this->client($account)->post($url, $body);
        } catch (ConnectionException) {
            throw new ProviderAuthorizationFailed;
        }
        if ($response->status() !== $status || strlen($response->body()) > self::MAX_BODY
            || ! is_string($response->json('id')) || $response->json('id') === '') {
            throw new ProviderAuthorizationFailed;
        }
    }

    private function graphCursor(mixed $link, string $expected): ?string
    {
        if (! is_string($link) || strlen($link) > 4096 || preg_match('/[^\x21-\x7e]/', $link)) {
            return null;
        }
        $parts = parse_url($link);
        $path = rawurldecode($parts['path'] ?? '');
        // Graph can represent the same folder as mailFolders/{id} or mailFolders('{id}').
        $path = preg_replace("~^(/v1\\.0/me/mailfolders)\\('([^']+)'\\)~i", '$1/$2', $path);
        $expectedPath = rawurldecode(parse_url($expected, PHP_URL_PATH));
        $canonical = static fn (string $value): string => preg_replace('~^/v1\\.0/me/mailfolders~i', '/v1.0/me/mailFolders', $value);
        $query = $parts['query'] ?? '';
        if (($parts['scheme'] ?? '') !== 'https' || strcasecmp($parts['host'] ?? '', 'graph.microsoft.com') !== 0
            || array_intersect_key($parts ?: [], array_flip(['user', 'pass', 'port', 'fragment']))
            || $canonical($path) !== $expectedPath || strlen($query) > 2048
            || ! preg_match('/(?:^|&)(?:\$|%24)skip(?:token)?=[^&]+/i', $query)) {
            return null;
        }

        return $query;
    }

    private function graphId(string $id): string
    {
        if (! preg_match('~^[A-Za-z0-9_+=/-]{1,512}$~D', $id)) {
            throw new ProviderAuthorizationFailed;
        }

        return rawurlencode($id);
    }

    private function client(MailAccount $account): PendingRequest
    {
        return Http::acceptJson()->withToken($this->access->token($account))
            ->withoutRedirecting()->connectTimeout(3)->timeout(6)
            ->withHeaders($account->provider === 'microsoft' ? ['Prefer' => 'IdType="ImmutableId"'] : [])
            ->withOptions(['progress' => static function ($total, $received): void {
                if ($total > self::MAX_BODY || $received > self::MAX_BODY) {
                    throw new ProviderAuthorizationFailed;
                }
            }]);
    }

    private function get(PendingRequest $client, string $url, array|string $query): array
    {
        try {
            $response = is_string($query) ? $client->get($url.'?'.$query) : $client->get($url, $query);
        } catch (ConnectionException) {
            throw new ProviderAuthorizationFailed;
        }
        $data = $response->ok() && strlen($response->body()) <= self::MAX_BODY ? $response->json() : null;
        if (! is_array($data)) {
            throw new ProviderAuthorizationFailed;
        }

        return $data;
    }
}
