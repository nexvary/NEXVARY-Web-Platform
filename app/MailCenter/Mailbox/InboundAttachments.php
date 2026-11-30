<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use App\Models\MailAttachment;
use finfo;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

final class InboundAttachments
{
    private const MAX_BYTES = MailAttachment::MAX_KIB * 1024;

    private const MAX_RESPONSE = 3 * 1024 * 1024;

    public function __construct(
        private readonly AccountAccess $access,
        private readonly ImapMailboxReader $imap,
    ) {}

    public function list(MailAccount $account, string $remoteId, ?array $gmailPayload = null): array
    {
        if (! in_array($account->provider, ['google', 'microsoft'], true)) {
            return [];
        }

        $parts = $gmailPayload === null
            ? $this->parts($this->client($account), $account->provider, rawurlencode($remoteId))
            : array_slice($this->gmailParts($gmailPayload), 0, MailAttachment::MAX_COUNT);

        return array_map(static fn (array $part): array => [
            'key' => hash('sha256', $part['id']),
            'name' => $part['name'],
            'size' => $part['size'],
        ], $parts);
    }

    public function imapList(string $raw): array
    {
        return array_map(static fn (array $file): array => [
            'key' => $file['key'],
            'name' => $file['name'],
            'size' => strlen($file['contents']),
        ], $this->imapFiles($raw));
    }

    private function imapFiles(string $raw): array
    {
        $files = [];
        foreach (ImapMessageContent::attachments($raw) as $index => $file) {
            $normalized = $this->validatedFile($file['name'], $file['contents']);
            if ($normalized !== null) {
                $files[] = $normalized + ['key' => hash('sha256', $index."\0".$file['name']."\0".$file['contents'])];
                if (count($files) === MailAttachment::MAX_COUNT) {
                    break;
                }
            }
        }

        return $files;
    }

    public function download(MailAccount $account, string $remoteId, string $key, string $imapFolder = 'INBOX'): ?array
    {
        if ($account->provider === 'custom') {
            foreach ($this->imapFiles($this->imap->raw($account, $remoteId, $imapFolder)) as $file) {
                if (hash_equals($file['key'], $key)) {
                    return $file;
                }
            }

            return null;
        }
        if (! in_array($account->provider, ['google', 'microsoft'], true)) {
            return null;
        }

        $client = $this->client($account);
        $message = rawurlencode($remoteId);
        foreach ($this->parts($client, $account->provider, $message) as $part) {
            if (! hash_equals(hash('sha256', $part['id']), $key)) {
                continue;
            }

            return $this->file($client, $account->provider, $message, $part);
        }

        return null;
    }

    /**
     * @param  list<array{key: string, name: string, size: int}>  $listed
     * @return list<array{name: string, media_type: string, size: int, contents: string}>
     */
    public function forwardFiles(MailAccount $account, string $remoteId, array $listed): array
    {
        if ($listed === []) {
            return [];
        }
        if (count($listed) > MailAttachment::MAX_COUNT || array_sum(array_column($listed, 'size')) > self::MAX_BYTES) {
            throw new ProviderAuthorizationFailed;
        }

        $message = rawurlencode($remoteId);
        if ($account->provider === 'custom') {
            $available = array_column($this->imapFiles($this->imap->raw($account, $remoteId)), null, 'key');
            $read = static fn (string $key): ?array => $available[$key] ?? null;
        } else {
            $client = $this->client($account);
            $available = [];
            foreach ($this->parts($client, $account->provider, $message) as $part) {
                $available[hash('sha256', $part['id'])] = $part;
            }
            $read = fn (string $key): ?array => isset($available[$key])
                ? $this->file($client, $account->provider, $message, $available[$key]) : null;
        }

        $files = [];
        foreach ($listed as $item) {
            $file = $read($item['key']);
            if ($file === null || strlen($file['contents']) !== $item['size']) {
                throw new ProviderAuthorizationFailed;
            }
            $files[] = [
                'name' => $file['name'],
                'media_type' => $file['media_type'],
                'size' => $item['size'],
                'contents' => base64_encode($file['contents']),
            ];
        }

        return $files;
    }

    private function file(PendingRequest $client, string $provider, string $message, array $part): ?array
    {
        $id = rawurlencode($part['id']);
        if ($provider === 'google') {
            $data = $this->request($client, 'https://gmail.googleapis.com/gmail/v1/users/me/messages/'.$message.'/attachments/'.$id)->json('data');
            $contents = is_string($data) ? base64_decode(strtr($data, '-_', '+/'), true) : false;
        } else {
            $contents = $this->request($client->accept('application/octet-stream'), 'https://graph.microsoft.com/v1.0/me/messages/'.$message.'/attachments/'.$id.'/$value')->body();
        }

        return is_string($contents) && strlen($contents) === $part['size']
            ? $this->validatedFile($part['name'], $contents) : null;
    }

    private function validatedFile(string $name, string $contents): ?array
    {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($contents);
        $extension = MailAttachment::FILE_TYPES[$mime] ?? null;
        if ($extension === null) {
            return null;
        }
        $name = preg_replace('/[^\pL\pN _.()-]/u', '', mb_scrub($name, 'UTF-8')) ?? '';

        return ['contents' => $contents, 'name' => $this->filenameStem($name).'.'.$extension, 'extension' => $extension, 'media_type' => $mime];
    }

    private function parts(PendingRequest $client, string $provider, string $message): array
    {
        if ($provider === 'google') {
            $payload = $this->request($client, 'https://gmail.googleapis.com/gmail/v1/users/me/messages/'.$message, [
                'format' => 'full',
                'fields' => 'payload',
            ])->json('payload');

            return is_array($payload) ? array_slice($this->gmailParts($payload), 0, MailAttachment::MAX_COUNT) : [];
        }

        $values = $this->request($client, 'https://graph.microsoft.com/v1.0/me/messages/'.$message.'/attachments', [
            '$select' => 'id,name,size,isInline,contentType',
            '$top' => 30,
        ])->json('value');
        $parts = [];
        foreach (array_slice((array) $values, 0, 30) as $value) {
            if (is_array($value) && ($value['@odata.type'] ?? null) === '#microsoft.graph.fileAttachment' && ($value['isInline'] ?? true) === false) {
                $part = $this->part($value['id'] ?? null, $value['name'] ?? null, $value['size'] ?? null);
                if ($part !== null) {
                    $parts[] = $part;
                }
            }
        }

        return array_slice($parts, 0, MailAttachment::MAX_COUNT);
    }

    private function gmailParts(array $node, int $depth = 0): array
    {
        if ($depth > 8 || ($node['mimeType'] ?? null) === 'message/rfc822') {
            return [];
        }
        $part = $this->part($node['body']['attachmentId'] ?? null, $node['filename'] ?? null, $node['body']['size'] ?? null);
        foreach ((array) ($node['headers'] ?? []) as $header) {
            if (is_string($header['name'] ?? null) && in_array(strtolower($header['name']), ['content-id', 'content-disposition'], true)
                && (strtolower($header['name']) === 'content-id' || ! is_string($header['value'] ?? null)
                    || ! preg_match('/^attachment(?:\s*;|\s*$)/iD', $header['value']))) {
                return [];
            }
        }
        $parts = $part === null ? [] : [$part];
        if (filled($node['filename'] ?? null)) {
            return $parts;
        }
        foreach (array_slice((array) ($node['parts'] ?? []), 0, 32) as $child) {
            if (is_array($child)) {
                array_push($parts, ...$this->gmailParts($child, $depth + 1));
                if (count($parts) >= MailAttachment::MAX_COUNT) {
                    break;
                }
            }
        }

        return $parts;
    }

    private function part(mixed $id, mixed $name, mixed $size): ?array
    {
        if (! is_string($id) || ! preg_match('~^[A-Za-z0-9_+=/-]{1,1024}$~D', $id) || ! is_string($name) || trim($name) === ''
            || ! is_int($size) || $size < 1 || $size > self::MAX_BYTES) {
            return null;
        }
        $clean = preg_replace('/[^\pL\pN _.()-]/u', '', mb_scrub($name, 'UTF-8')) ?? '';

        return ['id' => $id, 'name' => mb_substr(trim($clean, ' .'), 0, 140) ?: 'attachment', 'size' => $size];
    }

    private function filenameStem(string $name): string
    {
        return mb_substr(trim(pathinfo($name, PATHINFO_FILENAME), ' .'), 0, 100) ?: 'attachment';
    }

    private function client(MailAccount $account): PendingRequest
    {
        return Http::acceptJson()->withToken($this->access->token($account))->withoutRedirecting()->connectTimeout(5)->timeout(12)
            ->withOptions(['progress' => static function ($total, $downloaded): void {
                if ($total > self::MAX_RESPONSE || $downloaded > self::MAX_RESPONSE) {
                    throw new ProviderAuthorizationFailed;
                }
            }])->withHeaders($account->provider === 'microsoft' ? ['Prefer' => 'IdType="ImmutableId"'] : []);
    }

    private function request(PendingRequest $client, string $url, array $query = []): Response
    {
        try {
            $response = $client->get($url, $query);
        } catch (ConnectionException) {
            throw new ProviderAuthorizationFailed;
        }
        if (! $response->successful() || strlen($response->body()) > self::MAX_RESPONSE) {
            throw new ProviderAuthorizationFailed;
        }

        return $response;
    }
}
