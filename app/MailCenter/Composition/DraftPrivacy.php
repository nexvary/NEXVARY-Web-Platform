<?php

declare(strict_types=1);

namespace App\MailCenter\Composition;

use App\Models\MailAccount;
use App\Models\MailDraft;
use App\Models\MailIdentity;

final class DraftPrivacy
{
    private const SECRET = '~(\b(?:api[_ -]?key|password|access[_ -]?token|private[_ -]?key)\s*[:=]\s*)\S+~iu';

    private const IDENTIFIER = '~((?:\b(?:passport(?: number)?|national[ _-]?id|ssn|iban)\b|رقم جواز السفر|الرقم القومي|رقم الهوية|رقم الآيبان)\s*[:=]\s*)[\p{L}\p{N}][\p{L}\p{N} -]{2,39}~iu';

    public function __construct(private readonly FormattedBody $format, private readonly MailBrand $branding) {}

    public function inspect(MailIdentity $identity, MailDraft $draft): array
    {
        $from = $identity->senderAddress();
        $replyTo = $identity->replyMailbox?->address;
        $html = $this->format->draftHtml($draft);
        $formatted = $html !== null;
        $body = $draft->body;
        $htmlPreview = null;
        $formattedLinks = [];
        if ($html !== null && $body !== null) {
            $body = $this->format->text($html);
            if (! preg_match(self::SECRET, $body ?? '') && ! preg_match(self::IDENTIFIER, $body ?? '')
                && ! preg_match(self::SECRET, $draft->body) && ! preg_match(self::IDENTIFIER, $draft->body)) {
                $htmlPreview = $this->format->draftHtml($draft, activeLinks: false);
                preg_match_all('~<a href="([^"]+)">~', $html, $linkTargets);
                $formattedLinks = array_map(static fn (string $url): string => html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $linkTargets[1]);
            }
        }
        $content = implode("\n", [$from, $replyTo, $identity->display_name, $identity->signature, $draft->subject, $body]);
        $sanitized = $this->redact($formatted
            ? implode("\n", [$from, $replyTo, $identity->display_name, $identity->signature, $draft->subject])
            : $content);
        preg_match_all('~https?://[^\s<>"\']+~iu', $sanitized ?? '', $matches);
        $links = array_slice(array_values(array_unique([...$matches[0], ...$formattedLinks])), 0, 100);
        preg_match_all('~<img\b[^>]*?\bsrc\s*=\s*["\']?(https?://[^\s<>"\']+)~iu', $sanitized ?? '', $images);
        $imageLinks = array_filter($links, static fn (string $link): bool => (bool) preg_match(
            '/\.(?:png|jpe?g|gif|webp|svg|avif|bmp|ico)$/iD',
            (string) parse_url($link, PHP_URL_PATH),
        ));
        $imageSources = array_slice(array_values(array_unique([...$images[1], ...$imageLinks])), 0, 100);

        $brand = $this->branding->forDraft($identity->mailbox, $draft);
        $brandPreview = $brand === null ? null : [
            'label' => $this->redact($brand['label']),
            'font' => $brand['font'],
            'color' => $brand['color'],
            'layout' => $brand['layout'],
            'images' => array_map(static fn (array $asset): string => 'data:'.$asset['contentType'].';base64,'.$asset['contentBytes'], $brand['assets']),
        ];

        return [
            'brand' => $brandPreview,
            'from' => $from,
            'displayName' => $identity->display_name,
            'replyTo' => $replyTo,
            'threadedReply' => $draft->reply_context !== null,
            'recipients' => $draft->recipients ?? [],
            'cc' => $draft->recipient_groups['cc'] ?? [],
            'bcc' => $draft->recipient_groups['bcc'] ?? [],
            'subject' => $this->redact($draft->subject),
            'body' => $this->redact($body),
            'htmlBody' => $htmlPreview,
            'signature' => $this->redact($identity->signature),
            'links' => $links,
            'imageSources' => $imageSources,
            'flags' => [
                'platformReference' => stripos($content, 'nexvary') !== false,
                'credentials' => preg_match(self::SECRET, $content) === 1 || ($formatted && preg_match(self::SECRET, $draft->body ?? '') === 1),
                'identifiers' => preg_match(self::IDENTIFIER, $content) === 1 || ($formatted && preg_match(self::IDENTIFIER, $draft->body ?? '') === 1),
            ],
        ];
    }

    /**
     * @param  list<array{name: string, value: string}>  $headers
     * @return array{routing: list<string>, authentication: list<string>, relayCount: int}
     */
    public function deliveredHeaders(array $headers): array
    {
        $names = array_count_values(array_map(strtolower(...), array_column($headers, 'name')));

        return [
            'routing' => $this->presentHeaders($names, ['Return-Path', 'Received', 'X-Originating-IP']),
            'authentication' => $this->presentHeaders($names, ['Authentication-Results', 'Received-SPF', 'DKIM-Signature', 'ARC-Authentication-Results']),
            'relayCount' => $names['received'] ?? 0,
        ];
    }

    /** @param array<string, int> $names
     * @param  list<string>  $expected
     * @return list<string>
     */
    private function presentHeaders(array $names, array $expected): array
    {
        return array_values(array_filter($expected, static fn (string $name): bool => isset($names[strtolower($name)])));
    }

    public function inspectAttachmentName(string $name): array
    {
        $redacted = $this->redact($name);

        return [
            'name' => $redacted,
            'warning' => $redacted !== $name || stripos($name, 'nexvary') !== false,
        ];
    }

    public function referencesAnotherAccount(MailIdentity $identity, MailDraft $draft): bool
    {
        $selected = array_map(mb_strtolower(...), array_filter([$identity->senderAddress(), $identity->replyMailbox?->address]));
        $content = mb_strtolower(implode("\n", [$identity->display_name, $identity->signature, $draft->subject, $draft->body]));

        foreach (MailAccount::query()->where('user_id', $draft->user_id)->select('id', 'address')->lazyById() as $account) {
            $address = mb_strtolower($account->address);
            if (! in_array($address, $selected, true)
                && preg_match('~(?<![\p{L}\p{N}._+@-])'.preg_quote($address, '~').'(?![\p{L}\p{N}_+@-]|\.[\p{L}\p{N}])~u', $content) === 1) {
                return true;
            }
        }

        return false;
    }

    /** @param list<int> $attachmentIds */
    public function deliveryToken(MailDraft $draft, MailIdentity $identity, array $attachmentIds, ?string $deliveryRevision): string
    {
        return hash_hmac('sha256', json_encode([
            'mail-confirmation-v3',
            $deliveryRevision,
            $draft->user_id,
            $draft->getKey(),
            $identity->getKey(),
            $identity->mail_account_id,
            $identity->senderAddress(),
            $identity->display_name,
            $identity->replyMailbox?->address,
            $identity->signature,
            $draft->recipients,
            $draft->recipient_groups,
            $draft->subject,
            $draft->body,
            $draft->body_format,
            $attachmentIds,
            ...(($brand = $this->branding->forDraft($identity->mailbox, $draft)) === null ? [] : [$brand]),
            ...($draft->reply_context === null ? [] : [$draft->reply_context]),
        ], JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    private function redact(?string $value): ?string
    {
        return $value === null ? null : preg_replace([self::SECRET, self::IDENTIFIER], '$1••••', $value);
    }
}
