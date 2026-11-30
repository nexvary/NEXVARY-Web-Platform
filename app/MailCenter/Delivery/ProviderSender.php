<?php

declare(strict_types=1);

namespace App\MailCenter\Delivery;

use App\MailCenter\Mailbox\AccountAccess;
use App\MailCenter\Providers\Provider;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailDelivery;
use App\Models\MailLibraryItem;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final class ProviderSender
{
    public function __construct(private readonly AccountAccess $access) {}

    public function send(MailDelivery $delivery): SendResult
    {
        $mailbox = $delivery->mailbox;
        $message = $delivery->message;
        if (! $mailbox || strcasecmp($mailbox->address, $message['from']) !== 0
            || MailLibraryItem::anySuppressed((int) $mailbox->user_id, [...$message['to'], ...($message['cc'] ?? []), ...($message['bcc'] ?? [])])
            || ! User::query()->whereKey($mailbox->user_id)->where('role', 'owner')->where('is_admin', true)->exists()) {
            return new SendResult(DeliveryState::Failed);
        }
        $provider = Provider::tryFrom($mailbox->provider);
        if (! $provider) {
            return new SendResult(DeliveryState::Failed);
        }

        try {
            $token = $this->access->token($mailbox);
        } catch (ProviderAuthorizationFailed) {
            return new SendResult(DeliveryState::Failed);
        }

        $request = Http::acceptJson()->withToken($token)->withoutRedirecting()->connectTimeout(5)->timeout(15);
        try {
            $response = match ($provider) {
                Provider::Google => $request->post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', $this->gmail($message)),
                Provider::Microsoft => $request->post('https://graph.microsoft.com/v1.0/me/sendMail', $this->graph($message)),
            };
        } catch (ConnectionException) {
            return new SendResult(DeliveryState::Deferred);
        }

        if ($provider === Provider::Microsoft ? $response->status() === 202
            : $response->successful() && is_string($response->json('id')) && filled($response->json('id'))) {
            return new SendResult(DeliveryState::Accepted);
        }
        if ($response->status() === 429) {
            $header = trim($response->header('Retry-After'));
            $seconds = ctype_digit($header) ? (int) $header : max(0, (strtotime($header) ?: 0) - now()->getTimestamp());

            return $seconds > 604800
                ? new SendResult(DeliveryState::Deferred)
                : new SendResult(DeliveryState::Queued, $seconds);
        }

        return new SendResult($response->serverError() || $response->successful() ? DeliveryState::Deferred : DeliveryState::Failed);
    }

    private function gmail(array $message): array
    {
        $mime = (new Email)
            ->from(new Address($message['from'], $message['name'] ?? ''))
            ->subject($message['subject'])
            ->text($message['body']);
        if ($message['to']) {
            $mime->to(...$message['to']);
        }
        if (! empty($message['cc'])) {
            $mime->cc(...$message['cc']);
        }
        if ($message['replyTo']) {
            $mime->replyTo($message['replyTo']);
        }

        foreach ($message['attachments'] ?? [] as $file) {
            $mime->attach(base64_decode($file['contentBytes'], true), $file['name'], $file['contentType']);
        }

        $headers = $mime->getPreparedHeaders();
        if (! empty($message['bcc'])) {
            // Gmail's send API takes envelope recipients from the submitted MIME headers.
            $headers->addMailboxListHeader('Bcc', $message['bcc']);
        }

        $wire = $headers->toString().$mime->getBody()->toString();

        return ['raw' => rtrim(strtr(base64_encode($wire), '+/', '-_'), '=')];
    }

    private function graph(array $message): array
    {
        $from = ['address' => $message['from']];
        if ($message['name']) {
            $from['name'] = $message['name'];
        }

        $recipients = static fn (array $addresses): array => array_map(fn (string $address): array => ['emailAddress' => ['address' => $address]], $addresses);

        return [
            'message' => [
                'from' => ['emailAddress' => $from],
                'subject' => $message['subject'],
                'body' => ['contentType' => 'Text', 'content' => $message['body']],
                'toRecipients' => $recipients($message['to']),
                'ccRecipients' => $recipients($message['cc'] ?? []),
                'bccRecipients' => $recipients($message['bcc'] ?? []),
                'attachments' => array_map(fn (array $file): array => [
                    '@odata.type' => '#microsoft.graph.fileAttachment',
                    ...$file,
                ], $message['attachments'] ?? []),
                'replyTo' => $message['replyTo'] ? [['emailAddress' => ['address' => $message['replyTo']]]] : [],
            ],
            'saveToSentItems' => true,
        ];
    }
}
