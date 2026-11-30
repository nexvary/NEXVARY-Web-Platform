<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class FolderDirectory
{
    private const MAX_BODY = 524_288;

    private const MAX_FOLDERS = 50;

    public function __construct(
        private readonly AccountAccess $access,
        private readonly ImapMailboxReader $imap,
    ) {}

    public function read(MailAccount $account): array
    {
        if ($account->provider === 'custom') {
            return ['folders' => $this->imap->folders($account), 'limited' => false];
        }

        [$url, $query, $rows, $name] = match ($account->provider) {
            'google' => ['https://gmail.googleapis.com/gmail/v1/users/me/labels', ['fields' => 'labels(name)'], 'labels', 'name'],
            'microsoft' => ['https://graph.microsoft.com/v1.0/me/mailFolders', [
                '$select' => 'displayName,childFolderCount,unreadItemCount',
                '$top' => self::MAX_FOLDERS,
            ], 'value', 'displayName'],
            default => throw new ProviderAuthorizationFailed,
        };
        try {
            $response = Http::acceptJson()->withToken($this->access->token($account))
                ->withoutRedirecting()->connectTimeout(3)->timeout(6)
                ->withOptions(['progress' => static function ($total, $received): void {
                    if ($total > self::MAX_BODY || $received > self::MAX_BODY) {
                        throw new ProviderAuthorizationFailed;
                    }
                }])->get($url, $query);
        } catch (ConnectionException) {
            throw new ProviderAuthorizationFailed;
        }
        $data = $response->ok() && strlen($response->body()) <= self::MAX_BODY ? $response->json() : null;
        if (! is_array($data) || ! is_array($data[$rows] ?? null)) {
            throw new ProviderAuthorizationFailed;
        }

        $folders = [];
        foreach (array_slice($data[$rows], 0, self::MAX_FOLDERS) as $entry) {
            $value = is_array($entry) ? ($entry[$name] ?? null) : null;
            if (! is_string($value) || trim($value) === '') {
                continue;
            }
            $count = $entry['unreadItemCount'] ?? null;
            $folders[] = [
                'name' => mb_substr($value, 0, 255),
                'unread' => is_int($count) && $count >= 0 ? $count : null,
                'hasChildren' => is_int($entry['childFolderCount'] ?? null) && $entry['childFolderCount'] > 0,
            ];
        }

        return ['folders' => $folders, 'limited' => count($data[$rows]) > self::MAX_FOLDERS || isset($data['@odata.nextLink'])];
    }
}
