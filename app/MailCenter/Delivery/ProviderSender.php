<?php

declare(strict_types=1);

namespace App\MailCenter\Delivery;

use App\MailCenter\Confidential\ConfidentialMessages;
use App\MailCenter\Domains\DomainDiagnostics;
use App\MailCenter\Mailbox\AccountAccess;
use App\MailCenter\Providers\GoogleSenderAliases;
use App\MailCenter\Providers\PostmarkServer;
use App\MailCenter\Providers\Provider;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\MailCenter\Transport\SmtpSessionFactory;
use App\Models\MailAccount;
use App\Models\MailDelivery;
use App\Models\MailLibraryItem;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;

final class ProviderSender
{
    private const MAX_RESPONSE = 131_072;

    private const GRAPH_SEND = 'https://graph.microsoft.com/v1.0/me/sendMail';

    public function __construct(
        private readonly AccountAccess $access,
        private readonly SmtpSessionFactory $smtpSessions,
        private readonly DomainDiagnostics $domains,
        private readonly PostmarkServer $postmark,
    ) {}

    public function send(MailDelivery $delivery): SendResult
    {
        $mailbox = $delivery->mailbox;
        $message = $delivery->message;
        $recipients = [...$message['to'], ...($message['cc'] ?? []), ...($message['bcc'] ?? [])];
        if (! $mailbox || ! $mailbox->enabled
            || ! StagingRecipients::allows($recipients)
            || MailLibraryItem::anySuppressed((int) $mailbox->user_id, $recipients)
            || ! User::query()->whereKey($mailbox->user_id)->where('role', 'owner')->where('is_admin', true)->exists()) {
            return new SendResult(DeliveryState::Failed);
        }
        if (strcasecmp($mailbox->address, $message['from']) !== 0 && ! app(GoogleSenderAliases::class)->allows($mailbox, $message['from'])) {
            return new SendResult(DeliveryState::Failed);
        }
        if (isset($message['confidential_notice_id'])
            && ! app(ConfidentialMessages::class)->canNotify((int) $mailbox->user_id, $message['confidential_notice_id'])) {
            return new SendResult(DeliveryState::Failed);
        }
        if ($mailbox->provider === PostmarkServer::PROVIDER) {
            return $this->postmark->send($mailbox, $message);
        }
        if ($mailbox->provider === 'custom') {
            return $this->smtp($mailbox, $message);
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

        $request = Http::acceptJson()->withToken($token)->withoutRedirecting()->connectTimeout(5)->timeout(15)
            ->withOptions(['progress' => static function ($total, $received): void {
                if ($total > self::MAX_RESPONSE || $received > self::MAX_RESPONSE) {
                    throw new ProviderAuthorizationFailed;
                }
            }]);
        try {
            $response = match ($provider) {
                Provider::Google => $request->post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', $this->gmail($mailbox, $message)),
                Provider::Microsoft => isset($message['replyContext'])
                    ? $request->withBody(base64_encode($this->apiMime($message)), 'text/plain')->post(self::GRAPH_SEND)
                    : $request->post(self::GRAPH_SEND, $this->graph($message)),
            };
        } catch (ConnectionException|ProviderAuthorizationFailed) {
            return new SendResult(DeliveryState::Deferred);
        }

        if (strlen($response->body()) > self::MAX_RESPONSE) {
            return new SendResult(DeliveryState::Deferred);
        }
        if ($provider === Provider::Microsoft ? $response->status() === 202
            : $response->successful() && is_string($response->json('id')) && filled($response->json('id'))) {
            return new SendResult(DeliveryState::Accepted);
        }

        return SendResult::fromUnacceptedResponse($response);
    }

    private function smtp(MailAccount $mailbox, array $message): SendResult
    {
        if (! $mailbox->smtp_verified_at || ! $this->domains->senderVerified((int) $mailbox->user_id, $mailbox->address)) {
            return new SendResult(DeliveryState::Failed);
        }

        $mime = $this->mime($message);
        if (! empty($message['bcc'])) {
            $mime->bcc(...$message['bcc']);
        }

        try {
            $transport = $this->smtpSessions->make($mailbox->address, $mailbox->credentials);
            $transport->start();
        } catch (TransportExceptionInterface|ProviderAuthorizationFailed) {
            return new SendResult(DeliveryState::Failed);
        }

        try {
            $transport->send($mime);

            return new SendResult(DeliveryState::Accepted);
        } catch (TransportExceptionInterface) {
            return new SendResult(DeliveryState::Deferred);
        } finally {
            $transport->stop();
        }
    }

    private function mime(array $message): Email
    {
        $mime = (new Email)
            ->from(new Address($message['from'], $message['name'] ?? ''))
            ->subject($message['subject'])
            ->text($message['body']);
        if (isset($message['htmlBody'])) {
            $mime->html($message['htmlBody']);
        }
        if ($message['to']) {
            $mime->to(...$message['to']);
        }
        if (! empty($message['cc'])) {
            $mime->cc(...$message['cc']);
        }
        if ($message['replyTo']) {
            $mime->replyTo($message['replyTo']);
        }

        if (isset($message['replyContext'])) {
            $mime->getHeaders()->addIdHeader('In-Reply-To', $message['replyContext']['messageId']);
            $mime->getHeaders()->addIdHeader('References', $message['replyContext']['references']);
        }

        foreach ($message['attachments'] ?? [] as $file) {
            $part = new DataPart(base64_decode($file['contentBytes'], true), $file['name'], $file['contentType']);
            if (isset($file['contentId'])) {
                $part->asInline()->setContentId($file['contentId']);
            }
            $mime->addPart($part);
        }

        return $mime;
    }

    private function gmail(MailAccount $mailbox, array $message): array
    {
        $result = ['raw' => rtrim(strtr(base64_encode($this->apiMime($message)), '+/', '-_'), '=')];
        $reply = $message['replyContext'] ?? null;
        if (isset($reply['gmailThread']) && $mailbox->id === $reply['accountId']
            && $this->replySubject($message['subject']) === $this->replySubject($reply['originalSubject'])) {
            $result['threadId'] = $reply['gmailThread'];
        }

        return $result;
    }

    private function replySubject(string $subject): string
    {
        return trim(preg_replace('/^(?:re:\\s*)+/i', '', trim($subject)) ?? '');
    }

    private function apiMime(array $message): string
    {
        $mime = $this->mime($message);
        $headers = $mime->getPreparedHeaders();
        if (! empty($message['bcc'])) {
            // Provider MIME APIs read blind recipients from the submitted envelope headers.
            $headers->addMailboxListHeader('Bcc', $message['bcc']);
        }

        return $headers->toString().$mime->getBody()->toString();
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
                'body' => isset($message['htmlBody'])
                    ? ['contentType' => 'HTML', 'content' => $message['htmlBody']]
                    : ['contentType' => 'Text', 'content' => $message['body']],
                'toRecipients' => $recipients($message['to']),
                'ccRecipients' => $recipients($message['cc'] ?? []),
                'bccRecipients' => $recipients($message['bcc'] ?? []),
                'attachments' => array_map(fn (array $file): array => [
                    '@odata.type' => '#microsoft.graph.fileAttachment',
                    ...$file,
                    ...(isset($file['contentId']) ? ['isInline' => true] : []),
                ], $message['attachments'] ?? []),
                'replyTo' => $message['replyTo'] ? [['emailAddress' => ['address' => $message['replyTo']]]] : [],
            ],
            'saveToSentItems' => true,
        ];
    }
}
