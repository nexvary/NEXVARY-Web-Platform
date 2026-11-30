<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

final class ImapMessageContent
{
    public const LIMIT = 24_576;

    public static function read(string $message): array
    {
        $parts = explode("\r\n\r\n", $message, 2);
        if (count($parts) !== 2) {
            return ['body' => null, 'headers' => []];
        }

        [$raw, $body] = $parts;
        $headers = [];
        $mime = [];
        $unfolded = preg_replace('/\r\n[ \t]+/', ' ', $raw) ?? '';
        foreach (explode("\r\n", $unfolded) as $line) {
            if (! preg_match('/^([a-zA-Z0-9!#$%&\'*+.^_`|~-]{1,100}):[ \t]*(.*)$/D', $line, $header)) {
                continue;
            }
            $name = strtolower($header[1]);
            if (in_array($name, ['content-type', 'content-transfer-encoding', 'content-disposition'], true)) {
                $mime[$name][] = $header[2];
            }
            if (count($headers) < 150) {
                $headers[] = ['name' => $header[1], 'value' => mb_substr(mb_scrub($header[2], 'UTF-8'), 0, 4096)];
            }
        }

        return ['body' => strlen($message) < self::LIMIT ? self::plain($mime, $body) : null, 'headers' => $headers];
    }

    private static function plain(array $mime, string $body): ?string
    {
        foreach ($mime as $values) {
            if (count($values) !== 1) {
                return null;
            }
        }
        $type = $mime['content-type'][0] ?? 'text/plain';
        $disposition = $mime['content-disposition'][0] ?? 'inline';
        if (! preg_match('/^text\/plain(?:\s*;|\s*$)/i', $type) || preg_match('/;\s*name\s*=/i', $type)
            || ! preg_match('/^inline\s*$/iD', $disposition)) {
            return null;
        }

        $decoded = match (strtolower(trim($mime['content-transfer-encoding'][0] ?? '7bit'))) {
            '7bit', '8bit' => $body,
            'base64' => base64_decode($body, true),
            'quoted-printable' => quoted_printable_decode($body),
            default => null,
        };
        if (! is_string($decoded)) {
            return null;
        }

        preg_match('/;\s*charset\s*=\s*"?([a-z0-9_-]{1,30})"?\s*(?:;|$)/i', $type, $charset);
        $encoding = match (strtolower($charset[1] ?? 'utf-8')) {
            'us-ascii', 'ascii', 'utf-8', 'utf8' => 'UTF-8',
            'iso-8859-1', 'latin1' => 'ISO-8859-1',
            'windows-1252' => 'Windows-1252',
            default => null,
        };

        return $encoding === null ? null : str_replace("\x00", '', mb_convert_encoding($decoded, 'UTF-8', $encoding));
    }
}
