<?php

declare(strict_types=1);

namespace App\MailCenter\Providers;

use App\MailCenter\Delivery\DeliveryState;
use App\MailCenter\Delivery\SendResult;
use App\MailCenter\Domains\DomainDiagnostics;
use App\Models\MailAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use SensitiveParameter;
use Symfony\Component\Mime\Address;

final class PostmarkServer
{
    public const PROVIDER = 'postmark';

    private const BASE = 'https://api.postmarkapp.com';

    private const MAX_RESPONSE = 131_072;

    public function __construct(private readonly DomainDiagnostics $domains) {}

    public function verify(#[SensitiveParameter] string $token): int
    {
        try {
            $response = $this->client($token)->get(self::BASE.'/server');
        } catch (ConnectionException) {
            throw new ProviderAuthorizationFailed;
        }
        $id = $response->ok() && strlen($response->body()) <= self::MAX_RESPONSE ? $response->json('ID') : null;
        if (! is_int($id) || $id < 1) {
            throw new ProviderAuthorizationFailed;
        }

        return $id;
    }

    public function send(MailAccount $mailbox, array $message): SendResult
    {
        $token = $mailbox->credentials['server_token'] ?? null;
        if (! is_string($token) || ! preg_match('/^[A-Za-z0-9._-]{12,200}$/D', $token)
            || ! $this->domains->senderVerified((int) $mailbox->user_id, $mailbox->address)) {
            return new SendResult(DeliveryState::Failed);
        }

        $body = [
            'From' => (new Address($mailbox->address, $message['name'] ?? ''))->toString(),
            'To' => implode(',', $message['to']),
            'Cc' => implode(',', $message['cc'] ?? []),
            'Bcc' => implode(',', $message['bcc'] ?? []),
            'ReplyTo' => $message['replyTo'],
            'Subject' => $message['subject'],
            'TextBody' => $message['body'],
            'HtmlBody' => $message['htmlBody'] ?? null,
            'TrackOpens' => false,
            'TrackLinks' => 'None',
            'MessageStream' => 'outbound',
            'Attachments' => array_map(static fn (array $file): array => [
                'Name' => $file['name'],
                'Content' => $file['contentBytes'],
                'ContentType' => $file['contentType'],
            ], $message['attachments'] ?? []),
        ];
        $context = $message['replyContext'] ?? null;
        if ($context !== null) {
            $body['Headers'] = [
                ['Name' => 'In-Reply-To', 'Value' => '<'.$context['messageId'].'>'],
                ['Name' => 'References', 'Value' => '<'.implode('> <', $context['references']).'>'],
            ];
        }

        try {
            $response = $this->client($token)->post(self::BASE.'/email', array_filter($body, static fn ($value): bool => $value !== null && $value !== '' && $value !== []));
        } catch (ConnectionException|ProviderAuthorizationFailed) {
            return new SendResult(DeliveryState::Deferred);
        }
        if (strlen($response->body()) > self::MAX_RESPONSE) {
            return new SendResult(DeliveryState::Deferred);
        }
        if ($response->ok() && $response->json('ErrorCode') === 0 && is_string($response->json('MessageID')) && filled($response->json('MessageID'))) {
            return new SendResult(DeliveryState::Accepted);
        }
        if ($response->status() === 429) {
            return SendResult::rateLimited($response->header('Retry-After'));
        }

        return new SendResult($response->serverError() || $response->successful() ? DeliveryState::Deferred : DeliveryState::Failed);
    }

    private function client(#[SensitiveParameter] string $token): PendingRequest
    {
        return Http::acceptJson()->asJson()->withHeaders(['X-Postmark-Server-Token' => $token])->withoutRedirecting()
            ->connectTimeout(5)->timeout(12)->withOptions(['progress' => static function ($total, $received): void {
                if ($total > self::MAX_RESPONSE || $received > self::MAX_RESPONSE) {
                    throw new ProviderAuthorizationFailed;
                }
            }]);
    }
}
