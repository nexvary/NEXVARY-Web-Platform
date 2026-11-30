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
    private const BATCH_SIZE = 5;

    private const UID_WINDOW = 256;

    private const SUMMARY_FIELDS = '(UID FLAGS INTERNALDATE BODY.PEEK[HEADER.FIELDS (FROM SUBJECT MESSAGE-ID REFERENCES IN-REPLY-TO)])';

    public function __construct(private readonly MailEndpointResolver $resolver) {}

    public function sync(MailAccount $account, array $cached = []): InboxBatch
    {
        $imap = $this->open($account);

        try {
            [$validity, $total, $next] = $this->selectFolder($imap);
            $cursor = $account->imap_sync_cursor;
            if ($next !== null && ($cursor['validity'] ?? null) === $validity) {
                $batch = $this->since($imap, $validity, $cursor['last'], $next - 1);
                $uids = [];
                foreach (array_slice($cached, 0, 20) as $remoteId) {
                    if (preg_match('/^imap:'.preg_quote($validity, '/').':([1-9]\d{0,9})$/D', $remoteId, $match)) {
                        $uids[] = $match[1];
                    }
                }

                return new InboxBatch(
                    $batch->messages, $batch->imapCursor, $batch->hasMore,
                    flagUpdates: $this->readFlags($imap, $validity, array_values(array_unique($uids))),
                );
            }

            $messages = [];
            for ($sequence = $total; $sequence > max(0, $total - self::BATCH_SIZE); $sequence--) {
                $message = $this->summary($validity, $imap->command('FETCH '.$sequence.' '.self::SUMMARY_FIELDS));
                if ($message) {
                    $messages[] = $message;
                }
            }

            return new InboxBatch($messages, $next === null ? null : ['validity' => $validity, 'last' => $next - 1]);
        } finally {
            $imap->close();
        }
    }

    private function since(ImapSession $imap, string $validity, int $last, int $highest): InboxBatch
    {
        if ($last >= $highest) {
            return new InboxBatch([]);
        }

        $end = min($highest, $last + self::UID_WINDOW);
        $response = $imap->command('UID SEARCH UID '.($last + 1).':'.$end);
        $results = array_values(preg_grep('/^\* SEARCH(?: |$)/i', $response['lines']));
        if (count($results) !== 1 || ! preg_match('/^\* SEARCH((?: [1-9]\d{0,9})*)$/iD', $results[0], $matches)) {
            throw new ProviderAuthorizationFailed;
        }

        $uids = $matches[1] === '' ? [] : array_map('intval', explode(' ', trim($matches[1])));
        $uids = array_unique($uids);
        sort($uids, SORT_NUMERIC);
        if ($uids !== [] && ($uids[0] <= $last || end($uids) > $end)) {
            throw new ProviderAuthorizationFailed;
        }

        $messages = [];
        $batch = array_slice($uids, 0, self::BATCH_SIZE);
        foreach ($batch as $uid) {
            $response = $imap->command('UID FETCH '.$uid.' '.self::SUMMARY_FIELDS);
            if ($response['literals'] === [] && ! preg_grep('/^\* \d+ FETCH\b/i', $response['lines'])) {
                // The message may have been removed after the search.
                continue;
            }
            $message = $this->summary($validity, $response);
            if ($message?->remoteId !== 'imap:'.$validity.':'.$uid) {
                throw new ProviderAuthorizationFailed;
            }
            $messages[] = $message;
        }
        $last = count($uids) > self::BATCH_SIZE ? end($batch) : $end;

        return new InboxBatch($messages, ['validity' => $validity, 'last' => $last], $last < $highest);
    }

    public function setFlag(MailAccount $account, string $remoteId, MessageAction $action): void
    {
        if (! preg_match('/^imap:([1-9]\d{0,9}):([1-9]\d{0,9})$/D', $remoteId, $ids) || $action->movesMessage()) {
            throw new ProviderAuthorizationFailed;
        }
        $desired = $action->flags();
        $flag = match ($action) {
            MessageAction::MarkRead => '+FLAGS.SILENT (\Seen)',
            MessageAction::MarkUnread => '-FLAGS.SILENT (\Seen)',
            MessageAction::Star => '+FLAGS.SILENT (\Flagged)',
            MessageAction::Unstar => '-FLAGS.SILENT (\Flagged)',
        };

        $imap = $this->open($account);
        try {
            [$validity] = $this->selectFolder($imap, writable: true);
            if ($validity !== $ids[1]) {
                throw new ProviderAuthorizationFailed;
            }
            $imap->command('UID STORE '.$ids[2].' '.$flag);
            $actual = $this->readFlags($imap, $validity, [$ids[2]])[$remoteId] ?? [];
            if (array_intersect_key($actual, $desired) !== $desired) {
                throw new ProviderAuthorizationFailed;
            }
        } finally {
            $imap->close();
        }
    }

    private function readFlags(ImapSession $imap, string $validity, array $uids): array
    {
        if ($uids === []) {
            return [];
        }
        $response = $imap->command('UID FETCH '.implode(',', $uids).' (UID FLAGS)');
        $updates = [];
        foreach ($response['lines'] as $line) {
            if (preg_match('/^\* \d+ FETCH /i', $line)
                && preg_match('/\bUID ([1-9]\d{0,9})\b/i', $line, $uid) && in_array($uid[1], $uids, true)
                && preg_match('/\bFLAGS \(([^)]*)\)/i', $line, $flags)) {
                $updates['imap:'.$validity.':'.$uid[1]] = $this->flags($flags[1]);
            }
        }

        return $updates;
    }

    private function flags(string $flagList): array
    {
        $flags = preg_split('/\s+/', strtolower(trim($flagList))) ?: [];

        return ['unread' => ! in_array('\seen', $flags, true), 'starred' => in_array('\flagged', $flags, true)];
    }

    public function folders(MailAccount $account, string $reference = ''): array
    {
        $imap = $this->open($account);
        try {
            $response = $imap->command('LIST '.$this->quotedFolder($reference, allowEmpty: true).' "%"');
        } finally {
            $imap->close();
        }

        $folders = [];
        $literalIndex = 0;
        foreach ($response['lines'] as $line) {
            $literal = preg_match('/\{\d+\}$/D', $line) ? ($response['literals'][$literalIndex++] ?? '') : null;
            if (! preg_match('/^\* LIST \(([^)]*)\) (NIL|"(.)") (.+)$/iD', $line, $match)) {
                continue;
            }
            $attributes = explode(' ', strtolower($match[1]));
            $name = $literal ?? $match[4];
            if ($literal === null && str_starts_with($name, '"') && str_ends_with($name, '"')) {
                $name = strtr(substr($name, 1, -1), ['\\\\' => '\\', '\\"' => '"']);
            }
            $raw = $name;
            if (mb_check_encoding($name, 'UTF7-IMAP')) {
                $name = mb_convert_encoding($name, 'UTF-8', 'UTF7-IMAP');
            }
            $name = trim(preg_replace('/[\x00-\x1f\x7f]/', '', mb_scrub($name, 'UTF-8')) ?? '');
            if ($name !== '' && $this->validFolder($raw)) {
                $canBrowse = ! in_array('\noselect', $attributes, true);
                $childReference = $match[3] !== '' && in_array('\haschildren', $attributes, true) ? $raw.$match[3] : null;
                $folders[] = [
                    'id' => $raw,
                    'open' => $canBrowse,
                    'children' => $childReference !== null && $this->validFolder($childReference) ? $childReference : null,
                    'name' => mb_substr($name, 0, 255),
                    'unread' => null,
                    'hasChildren' => $childReference !== null,
                ];
            }
        }

        return $folders;
    }

    public function raw(MailAccount $account, string $remoteId, string $folder = 'INBOX'): string
    {
        if (! preg_match('/^imap:([1-9]\d{0,9}):([1-9]\d{0,9})$/D', $remoteId, $ids)) {
            throw new ProviderAuthorizationFailed;
        }

        $imap = $this->open($account);
        try {
            [$validity] = $this->selectFolder($imap, folder: $folder);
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

            return $response['literals'][0];
        } finally {
            $imap->close();
        }
    }

    public function createFolder(MailAccount $account, string $name): void
    {
        $folder = $this->quotedFolder(mb_convert_encoding($name, 'UTF7-IMAP', 'UTF-8'));
        $imap = $this->open($account);
        try {
            $imap->command('CREATE '.$folder);
        } finally {
            $imap->close();
        }
    }

    /** @return array{messages: list<InboxMessage>, limited: bool} */
    public function folderMessages(MailAccount $account, string $folder): array
    {
        $imap = $this->open($account);
        $messages = [];
        try {
            [$validity, $total] = $this->selectFolder($imap, folder: $folder);
            for ($sequence = $total; $sequence > max(0, $total - self::BATCH_SIZE); $sequence--) {
                $message = $this->summary($validity, $imap->command('FETCH '.$sequence.' '.self::SUMMARY_FIELDS));
                if ($message !== null) {
                    $messages[] = $message;
                }
            }
        } finally {
            $imap->close();
        }

        return ['messages' => $messages, 'limited' => $total > self::BATCH_SIZE];
    }

    private function validFolder(string $folder): bool
    {
        return (bool) preg_match('/^[\x20-\x7e]{1,512}$/D', $folder) && mb_check_encoding($folder, 'UTF7-IMAP');
    }

    private function quotedFolder(string $folder, bool $allowEmpty = false): string
    {
        if (! ($allowEmpty && $folder === '') && ! $this->validFolder($folder)) {
            throw new ProviderAuthorizationFailed;
        }

        return '"'.addcslashes($folder, '\\\\"').'"';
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

    /** @return array{string, int, ?int} */
    private function selectFolder(ImapSession $imap, bool $writable = false, string $folder = 'INBOX'): array
    {
        $target = $folder === 'INBOX' ? 'INBOX' : $this->quotedFolder($folder);
        $selected = implode("\n", $imap->command(($writable ? 'SELECT ' : 'EXAMINE ').$target)['lines']);
        if (! preg_match('/^\* (\d{1,10}) EXISTS$/m', $selected, $number)
            || ! preg_match('/\[UIDVALIDITY ([1-9]\d{0,9})\]/i', $selected, $validity)) {
            throw new ProviderAuthorizationFailed;
        }

        preg_match('/\[UIDNEXT ([1-9]\d{0,9})\]/i', $selected, $next);

        return [$validity[1], (int) $number[1], isset($next[1]) ? (int) $next[1] : null];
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
        $state = $this->flags($flags[1] ?? '');

        return new InboxMessage(
            'imap:'.$validity.':'.$id[1],
            $this->decode($from[1] ?? ''),
            $this->decode($subject[1] ?? ''),
            '',
            $state['unread'],
            CarbonImmutable::createFromTimestamp($unix, 'UTC'),
            ImapThreadReference::root($unfolded),
            $state['starred'],
        );
    }

    private function decode(string $header): string
    {
        $header = function_exists('iconv_mime_decode') ? (@iconv_mime_decode($header, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8') ?: $header) : $header;

        return mb_substr(mb_scrub($header, 'UTF-8'), 0, 512);
    }
}
