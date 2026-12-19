<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\MailCenter\Providers\Provider;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class MessageDetailReader
{
    private const MAX_RESPONSE_BYTES = 2_097_152;

    public function __construct(
        private readonly AccountAccess $access,
        private readonly ImapMailboxReader $imap,
        private readonly InboundAttachments $attachments,
    ) {}

    public function read(MailAccount $account, string $remote, string $imapFolder = 'INBOX'): array
    {
        if ($account->provider === 'custom') {
            $raw = $this->imap->raw($account, $remote, $imapFolder);

            return ImapMessageContent::read($raw) + [
                'attachments' => $this->attachments->imapList($raw),
                'hasAttachments' => strlen($raw) >= ImapMessageContent::LIMIT || preg_match('/^Content-Disposition:[ \t]*attachment\b/im', $raw) === 1,
            ];
        }

        $provider = Provider::tryFrom($account->provider) ?? throw new ProviderAuthorizationFailed;
        $token = $this->access->token($account);
        $client = Http::acceptJson()->withToken($token)->withoutRedirecting()->connectTimeout(5)->timeout(12)
            ->withOptions(['progress' => static function ($total, $downloaded): void {
                if ($total > self::MAX_RESPONSE_BYTES || $downloaded > self::MAX_RESPONSE_BYTES) {
                    throw new ProviderAuthorizationFailed;
                }
            }]);
        try {
            $response = match ($provider) {
                Provider::Google => $client->get('https://gmail.googleapis.com/gmail/v1/users/me/messages/'.rawurlencode($remote), [
                    'format' => 'full',
                    'fields' => 'payload,threadId,labelIds',
                ]),
                Provider::Microsoft => $client->withHeaders(['Prefer' => 'outlook.body-content-type="text", IdType="ImmutableId"'])
                    ->get('https://graph.microsoft.com/v1.0/me/messages/'.rawurlencode($remote), [
                        '$select' => 'body,internetMessageHeaders,hasAttachments,isRead,flag',
                    ]),
                default => throw new ProviderAuthorizationFailed,
            };
        } catch (ConnectionException) {
            throw new ProviderAuthorizationFailed;
        }
        $data = $response->successful() && strlen($response->body()) <= self::MAX_RESPONSE_BYTES ? $response->json() : null;
        if (! is_array($data)) {
            throw new ProviderAuthorizationFailed;
        }

        if ($provider === Provider::Google) {
            $payload = (array) ($data['payload'] ?? []);

            $labels = $data['labelIds'] ?? null;

            return [
                'unread' => is_array($labels) ? in_array('UNREAD', $labels, true) : null,
                'starred' => is_array($labels) ? in_array('STARRED', $labels, true) : null,
                'body' => $this->bodyPart($payload, 'text/plain') ?? $this->bodyPart($payload, 'text/html'),
                'headers' => $this->headers((array) ($payload['headers'] ?? [])),
                'threadId' => $data['threadId'] ?? null,
                'attachments' => $this->attachments->list($account, $remote, $payload),
                'hasAttachments' => $this->hasGmailAttachments($payload),
            ];
        }

        $body = $data['body']['content'] ?? null;
        $type = $data['body']['contentType'] ?? '';

        return [
            'unread' => is_bool($data['isRead'] ?? null) ? ! $data['isRead'] : null,
            'starred' => isset($data['flag']['flagStatus']) ? $data['flag']['flagStatus'] === 'flagged' : null,
            'body' => is_string($body) && is_string($type) ? match (strtolower($type)) {
                'text' => mb_substr($body, 0, 100000),
                'html' => HtmlMessageText::read($body),
                default => null,
            } : null,
            'headers' => $this->headers((array) ($data['internetMessageHeaders'] ?? [])),
            'attachments' => ($data['hasAttachments'] ?? false) === true ? $this->graphAttachments($account, $remote) : [],
            'hasAttachments' => ($data['hasAttachments'] ?? false) === true,
        ];
    }

    private function hasGmailAttachments(array $part, int $depth = 0): bool
    {
        if (filled($part['filename'] ?? null) || isset($part['body']['attachmentId'])) {
            return true;
        }
        foreach ($depth < 8 ? array_slice((array) ($part['parts'] ?? []), 0, 32) : [] as $child) {
            if (is_array($child) && $this->hasGmailAttachments($child, $depth + 1)) {
                return true;
            }
        }

        return false;
    }

    private function graphAttachments(MailAccount $account, string $remote): array
    {
        try {
            return $this->attachments->list($account, $remote);
        } catch (ProviderAuthorizationFailed) {
            return [];
        }
    }

    private function bodyPart(array $part, string $type, int $depth = 0): ?string
    {
        $partType = strtolower(is_string($part['mimeType'] ?? null) ? $part['mimeType'] : '');
        if ($depth > 8 || filled($part['filename'] ?? null) || $partType === 'message/rfc822') {
            return null;
        }
        foreach ((array) ($part['headers'] ?? []) as $header) {
            if (is_string($header['name'] ?? null) && strcasecmp($header['name'], 'Content-Disposition') === 0
                && (! is_string($header['value'] ?? null) || ! preg_match('/^inline\s*$/iD', $header['value']))) {
                return null;
            }
        }
        if ($partType === $type) {
            $encoded = $part['body']['data'] ?? null;
            if (is_string($encoded) && strlen($encoded) <= 512000) {
                $decoded = base64_decode(strtr($encoded, '-_', '+/'), true);
                if ($decoded !== false) {
                    return $type === 'text/html' ? HtmlMessageText::read($decoded) : mb_substr(mb_scrub($decoded, 'UTF-8'), 0, 100000);
                }
            }
        }
        foreach (array_slice((array) ($part['parts'] ?? []), 0, 32) as $child) {
            $value = is_array($child) ? $this->bodyPart($child, $type, $depth + 1) : null;
            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    private function headers(array $headers): array
    {
        $result = [];
        foreach (array_slice($headers, 0, 150) as $header) {
            $name = $header['name'] ?? null;
            $value = $header['value'] ?? null;
            if (is_string($name) && preg_match('/^[a-zA-Z0-9!#$%&\'*+.^_`|~-]{1,100}$/D', $name) && is_string($value)) {
                $result[] = ['name' => $name, 'value' => mb_substr($value, 0, 4096)];
            }
        }

        return $result;
    }
}
