<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\MailCenter\Transport\ImapSession;
use App\MailCenter\Transport\MailEndpointResolver;
use App\Models\MailAccount;
use Carbon\CarbonImmutable;

final class ImapMailboxReader
{
    public function __construct(private readonly MailEndpointResolver $resolver) {}

    /** @return list<InboxMessage> */
    public function latest(MailAccount $account): array
    {
        $credentials = $account->credentials;
        $host = $credentials['imap_host'] ?? null;
        $password = $credentials['imap_password'] ?? null;
        if (! $account->enabled || ! is_string($host) || ! is_string($password)) {
            throw new ProviderAuthorizationFailed;
        }
        $imap = ImapSession::login($this->resolver, $host, $account->address, $password);

        try {
            $selected = implode("\n", $imap->command('EXAMINE INBOX')['lines']);
            if (! preg_match('/^\* (\d{1,10}) EXISTS$/m', $selected, $number)
                || ! preg_match('/\[UIDVALIDITY (\d{1,10})\]/i', $selected, $validity)) {
                throw new ProviderAuthorizationFailed;
            }

            $messages = [];
            $total = (int) $number[1];
            for ($sequence = $total; $sequence > max(0, $total - 5); $sequence--) {
                $response = $imap->command('FETCH '.$sequence.' (UID FLAGS INTERNALDATE BODY.PEEK[HEADER.FIELDS (FROM SUBJECT)])');
                $message = $this->summary($validity[1], $response);
                if ($message) {
                    $messages[] = $message;
                }
            }

            return $messages;
        } finally {
            $imap->close();
        }
    }

    private function summary(string $validity, array $response): ?InboxMessage
    {
        $metadata = implode(' ', $response['lines']);
        if (! preg_match('/\bUID (\d{1,10})\b/i', $metadata, $id)
            || ! preg_match('/\bINTERNALDATE "([^"]{1,48})"/i', $metadata, $date)) {
            return null;
        }
        $unix = strtotime($date[1]);
        if ($unix === false) {
            return null;
        }
        $raw = $response['literals'][0] ?? '';
        $unfolded = preg_replace('/\r\n[ \t]+/', ' ', $raw) ?? '';
        preg_match('/^From:[ \t]*([^\r\n]*)/im', $unfolded, $from);
        preg_match('/^Subject:[ \t]*([^\r\n]*)/im', $unfolded, $subject);
        preg_match('/\bFLAGS \(([^)]*)\)/i', $metadata, $flags);

        return new InboxMessage(
            'imap:'.$validity.':'.$id[1],
            $this->decode($from[1] ?? ''),
            $this->decode($subject[1] ?? ''),
            '',
            ! in_array('\\seen', preg_split('/\s+/', strtolower(trim($flags[1] ?? ''))) ?: [], true),
            CarbonImmutable::createFromTimestamp($unix, 'UTC'),
        );
    }

    private function decode(string $header): string
    {
        $header = function_exists('iconv_mime_decode') ? (@iconv_mime_decode($header, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8') ?: $header) : $header;

        return mb_substr(mb_scrub($header, 'UTF-8'), 0, 512);
    }
}
