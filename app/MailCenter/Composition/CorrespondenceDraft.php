<?php

declare(strict_types=1);

namespace App\MailCenter\Composition;

use App\MailCenter\Mailbox\MessageIdentifiers;
use App\Models\MailAccount;
use App\Models\MailMessage;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Exception\RfcComplianceException;

final class CorrespondenceDraft
{
    public const MODES = ['reply', 'reply-all', 'forward'];

    /** @return list<string> */
    public function available(MailAccount $mailbox, MailMessage $message, ?array $details): array
    {
        return array_values(array_filter(self::MODES, fn (string $mode): bool => $this->recipients($mailbox, $message, $details, $mode) !== null));
    }

    public function prepare(MailAccount $mailbox, MailMessage $message, ?array $details, string $mode): ?array
    {
        $recipients = $this->recipients($mailbox, $message, $details, $mode);
        if ($recipients === null) {
            return null;
        }
        $subject = trim(preg_replace('/[\x00-\x1f\x7f]+/', ' ', $message->subject) ?? '');
        $forward = $mode === 'forward';
        $prefix = $forward ? 'Fwd: ' : 'Re: ';
        $localized = $subject === '' ? __('mail_center.original_no_subject') : $subject;
        $original = $details['body'] ?? null;
        $body = match (true) {
            $forward => "\n\n".__('mail_center.forwarded_message')."\n"
                .__('mail_center.original_from', ['sender' => $message->sender])."\n"
                .__('mail_center.original_date', ['date' => $message->received_at->utc()->format('Y-m-d H:i').' UTC'])."\n"
                .__('mail_center.original_subject', ['subject' => $localized])."\n\n".$original,
            filled($original) => "\n\n> ".str_replace("\n", "\n> ", str_replace(["\r\n", "\r"], "\n", $original)),
            default => null,
        };
        $headers = $details['headers'] ?? [];
        $parent = $forward ? null : MessageIdentifiers::single($this->field($headers, 'Message-ID') ?? '');
        $context = null;
        if ($parent !== null) {
            $references = array_values(array_unique(array_filter(
                MessageIdentifiers::in($this->field($headers, 'References') ?? ''),
                static fn (string $id): bool => $id !== $parent,
            )));
            if ($references === []) {
                $previous = MessageIdentifiers::single($this->field($headers, 'In-Reply-To') ?? '');
                if ($previous !== null && $previous !== $parent) {
                    $references[] = $previous;
                }
            }
            $threadId = $details['threadId'] ?? null;
            $context = [
                'messageId' => $parent,
                'references' => $references === [] ? [$parent] : [$references[0], ...array_slice(array_slice($references, 1), -8), $parent],
                'accountId' => $mailbox->id,
                'originalSubject' => $subject,
                'gmailThread' => is_string($threadId) && preg_match('/^[A-Za-z0-9_-]{1,256}$/D', $threadId) ? $threadId : null,
            ];
        }

        return [
            'subject' => mb_substr(preg_match($forward ? '/^fwd?:/i' : '/^re:/i', $localized) ? $localized : $prefix.$localized, 0, 255),
            'body' => $body === null ? null : mb_substr(mb_scrub($body, 'UTF-8'), 0, 50000),
            'recipients' => $recipients['to'],
            'recipient_groups' => ['cc' => $recipients['cc'], 'bcc' => []],
            'reply_context' => $context,
        ];
    }

    private function recipients(MailAccount $mailbox, MailMessage $message, ?array $details, string $mode): ?array
    {
        if ($mode === 'forward') {
            return filled($details['body'] ?? null) ? ['to' => [], 'cc' => []] : null;
        }
        $headers = $details['headers'] ?? [];
        $reply = $this->field($headers, 'Reply-To');
        $from = $this->field($headers, 'From');
        if ($reply === null || ($reply === '' && $from === null)) {
            return null;
        }
        $to = $this->addresses($reply ?: ($from ?: $message->sender));
        if ($to === null || $to === []) {
            return null;
        }
        if ($mode === 'reply') {
            return ['to' => $this->distinct($to), 'cc' => []];
        }
        $originalTo = $this->field($headers, 'To');
        $originalCc = $this->field($headers, 'Cc');
        if ($originalTo === null || $originalCc === null || ($originalTo === '' && $originalCc === '')) {
            return null;
        }
        $extraTo = $this->addresses($originalTo);
        $cc = $this->addresses($originalCc);
        if ($extraTo === null || $cc === null) {
            return null;
        }
        $ownerAddresses = MailAccount::query()->where('user_id', $mailbox->user_id)->get(['address'])->pluck('address')->all();
        $to = $this->distinct([...$to, ...$extraTo], $ownerAddresses);
        $cc = $this->distinct($cc, [...$ownerAddresses, ...$to]);

        return $to !== [] && count($to) + count($cc) <= 50 ? ['to' => $to, 'cc' => $cc] : null;
    }

    /** Returns an empty string for an absent header and null when it is ambiguous or invalid. */
    private function field(array $headers, string $name): ?string
    {
        $values = [];
        foreach ($headers as $header) {
            if (strcasecmp($header['name'], $name) === 0) {
                $values[] = $header['value'];
            }
        }
        if ($values === []) {
            return '';
        }
        if (count($values) !== 1) {
            return null;
        }
        $value = preg_replace('/\r\n[ \t]+/', ' ', $values[0]);

        return $value !== null && strlen($value) <= 4096 && ! preg_match('/[\x00-\x08\x0a-\x1f\x7f]/', $value)
            ? trim($value) : null;
    }

    private function addresses(string $value): ?array
    {
        if ($value === '') {
            return [];
        }
        if (strlen($value) > 4096 || preg_match('/[\x00-\x08\x0a-\x1f\x7f]/', $value)) {
            return null;
        }
        // Protect commas in quoted names and angle-addresses while splitting the address list.
        $parts = preg_split('~"(?:[^"\\\\]|\\\\.)*"(*SKIP)(*F)|<(?:"(?:[^"\\\\]|\\\\.)*"|[^"<>])*>(*SKIP)(*F)|,~', $value);
        if (! is_array($parts) || count($parts) > 50) {
            return null;
        }
        $addresses = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if (str_contains($part, '<')) {
                if (! preg_match('~^(?:[^"<>:;]|"(?:[^"\\\\]|\\\\.)*")*<([^<>]+)>$~D', $part, $match)) {
                    return null;
                }
                $part = trim($match[1]);
            }
            if (strlen($part) > 254 || preg_match('/[\x00-\x1f\x7f]/D', $part)) {
                return null;
            }
            try {
                $addresses[] = (new Address($part))->getAddress();
            } catch (RfcComplianceException|\InvalidArgumentException) {
                return null;
            }
        }

        return $addresses;
    }

    private function distinct(array $addresses, array $excluded = []): array
    {
        $seen = array_fill_keys(array_map(mb_strtolower(...), $excluded), true);
        $unique = [];
        foreach ($addresses as $address) {
            $key = mb_strtolower($address);
            if (! isset($seen[$key])) {
                $unique[] = $address;
                $seen[$key] = true;
            }
        }

        return $unique;
    }
}
