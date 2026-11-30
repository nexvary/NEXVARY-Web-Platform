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
        $imap = $this->open($account);

        try {
            [$validity, $total] = $this->selectInbox($imap);
            $messages = [];
            for ($sequence = $total; $sequence > max(0, $total - 5); $sequence--) {
                $response = $imap->command('FETCH '.$sequence.' (UID FLAGS INTERNALDATE BODY.PEEK[HEADER.FIELDS (FROM SUBJECT)])');
                $message = $this->summary($validity, $response);
                if ($message) {
                    $messages[] = $message;
                }
            }

            return $messages;
        } finally {
            $imap->close();
        }
    }

    public function detail(MailAccount $account, string $remoteId): array
    {
        if (! preg_match('/^imap:([1-9]\d{0,9}):([1-9]\d{0,9})$/D', $remoteId, $ids)) {
            throw new ProviderAuthorizationFailed;
        }

        $imap = $this->open($account);
        try {
            [$validity] = $this->selectInbox($imap);
            if ($validity !== $ids[1]) {
                throw new ProviderAuthorizationFailed;
            }

            // Restrict the download to a small prefix and leave the message read state untouched.
            $response = $imap->command('UID FETCH '.$ids[2].' (UID BODY.PEEK[]<0.'.ImapMessageContent::LIMIT.'>)');
            $metadata = implode(' ', $response['lines']);
            if (count($response['literals']) !== 1 || ! preg_match('/\bUID (\d+)\b/i', $metadata, $uid)
                || $uid[1] !== $ids[2] || ! preg_match('/\bBODY\[\]<0> \{\d+\}/i', $metadata)) {
                throw new ProviderAuthorizationFailed;
            }

            return ImapMessageContent::read($response['literals'][0]);
        } finally {
            $imap->close();
        }
    }

    private function open(MailAccount $account): ImapSession
    {
        $credentials = $account->credentials;
        $host = $credentials['imap_host'] ?? null;
        $password = $credentials['imap_password'] ?? null;
        if (! $account->enabled || ! is_string($host) || ! is_string($password)) {
            throw new ProviderAuthorizationFailed;
        }

        return ImapSession::login($this->resolver, $host, $account->address, $password);
    }

    /** @return array{string, int} */
    private function selectInbox(ImapSession $imap): array
    {
        $selected = implode("\n", $imap->command('EXAMINE INBOX')['lines']);
        if (! preg_match('/^\* (\d{1,10}) EXISTS$/m', $selected, $number)
            || ! preg_match('/\[UIDVALIDITY ([1-9]\d{0,9})\]/i', $selected, $validity)) {
            throw new ProviderAuthorizationFailed;
        }

        return [$validity[1], (int) $number[1]];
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
