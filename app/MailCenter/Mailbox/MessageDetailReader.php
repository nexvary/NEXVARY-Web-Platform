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
    ) {}

    public function read(MailAccount $account, string $remote): array
    {
        if ($account->provider === 'custom') {
            return $this->imap->detail($account, $remote);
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
                    'fields' => 'payload',
                ]),
                Provider::Microsoft => $client->withHeaders(['Prefer' => 'outlook.body-content-type="text", IdType="ImmutableId"'])
                    ->get('https://graph.microsoft.com/v1.0/me/messages/'.rawurlencode($remote), [
                        '$select' => 'body,internetMessageHeaders',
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

            return ['body' => $this->plainPart($payload), 'headers' => $this->headers((array) ($payload['headers'] ?? []))];
        }

        $body = $data['body']['content'] ?? null;
        $type = $data['body']['contentType'] ?? '';

        return [
            'body' => is_string($type) && strtolower($type) === 'text' && is_string($body) ? mb_substr($body, 0, 100000) : null,
            'headers' => $this->headers((array) ($data['internetMessageHeaders'] ?? [])),
        ];
    }

    private function plainPart(array $part, int $depth = 0): ?string
    {
        if ($depth > 8) {
            return null;
        }
        if (($part['mimeType'] ?? null) === 'text/plain' && blank($part['filename'] ?? null)) {
            $encoded = $part['body']['data'] ?? null;
            if (is_string($encoded) && strlen($encoded) <= 512000) {
                $decoded = base64_decode(strtr($encoded, '-_', '+/'), true);
                if ($decoded !== false) {
                    return mb_substr(mb_scrub($decoded, 'UTF-8'), 0, 100000);
                }
            }
        }
        foreach (array_slice((array) ($part['parts'] ?? []), 0, 32) as $child) {
            $value = is_array($child) ? $this->plainPart($child, $depth + 1) : null;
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
