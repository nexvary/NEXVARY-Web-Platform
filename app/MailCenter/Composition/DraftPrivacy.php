<?php

declare(strict_types=1);

namespace App\MailCenter\Composition;

use App\Models\MailDraft;
use App\Models\MailIdentity;

final class DraftPrivacy
{
    private const SECRET = '~(\b(?:api[_ -]?key|password|access[_ -]?token|private[_ -]?key)\s*[:=]\s*)\S+~iu';

    private const IDENTIFIER = '~((?:\b(?:passport(?: number)?|national[ _-]?id|ssn|iban)\b|رقم جواز السفر|الرقم القومي|رقم الهوية|رقم الآيبان)\s*[:=]\s*)[\p{L}\p{N}][\p{L}\p{N} -]{2,39}~iu';

    public function inspect(MailIdentity $identity, MailDraft $draft): array
    {
        $from = $identity->mailbox->address;
        $replyTo = $identity->replyMailbox?->address;
        $content = implode("\n", [$from, $replyTo, $identity->display_name, $identity->signature, $draft->subject, $draft->body]);
        $sanitized = $this->redact($content);
        preg_match_all('~https?://[^\s<>"\']+~iu', $sanitized ?? '', $matches);
        $links = array_slice(array_values(array_unique($matches[0])), 0, 100);
        preg_match_all('~<img\b[^>]*?\bsrc\s*=\s*["\']?(https?://[^\s<>"\']+)~iu', $sanitized ?? '', $images);
        $imageLinks = array_filter($links, static fn (string $link): bool => (bool) preg_match(
            '/\.(?:png|jpe?g|gif|webp|svg|avif|bmp|ico)$/iD',
            (string) parse_url($link, PHP_URL_PATH),
        ));
        $imageSources = array_slice(array_values(array_unique([...$images[1], ...$imageLinks])), 0, 100);

        return [
            'from' => $from,
            'displayName' => $identity->display_name,
            'replyTo' => $replyTo,
            'recipients' => $draft->recipients ?? [],
            'cc' => $draft->recipient_groups['cc'] ?? [],
            'bcc' => $draft->recipient_groups['bcc'] ?? [],
            'subject' => $this->redact($draft->subject),
            'body' => $this->redact($draft->body),
            'signature' => $this->redact($identity->signature),
            'links' => $links,
            'imageSources' => $imageSources,
            'flags' => [
                'platformReference' => stripos($content, 'nexvary') !== false,
                'credentials' => preg_match(self::SECRET, $content) === 1,
                'identifiers' => preg_match(self::IDENTIFIER, $content) === 1,
            ],
        ];
    }

    /** @param list<int> $attachmentIds */
    public function deliveryToken(MailDraft $draft, MailIdentity $identity, array $attachmentIds): string
    {
        return hash_hmac('sha256', json_encode([
            'mail-confirmation-v1',
            $draft->user_id,
            $draft->getKey(),
            $identity->getKey(),
            $identity->mail_account_id,
            $identity->mailbox->address,
            $identity->display_name,
            $identity->replyMailbox?->address,
            $identity->signature,
            $draft->recipients,
            $draft->recipient_groups,
            $draft->subject,
            $draft->body,
            $attachmentIds,
        ], JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    private function redact(?string $value): ?string
    {
        return $value === null ? null : preg_replace([self::SECRET, self::IDENTIFIER], '$1••••', $value);
    }
}
