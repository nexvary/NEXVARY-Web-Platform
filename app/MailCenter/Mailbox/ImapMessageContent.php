<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

final class ImapMessageContent
{
    public const LIMIT = 24_576;

    public static function read(string $message): array
    {
        $entity = self::entity($message, 0, strlen($message) < self::LIMIT);

        return ['body' => $entity['body']['text'] ?? null, 'headers' => $entity['headers']];
    }

    private static function entity(string $message, int $depth, bool $complete = true): array
    {
        $parts = self::parts($message);
        if ($parts === null) {
            return ['body' => null, 'headers' => []];
        }
        [$body, $headers, $mime] = $parts;

        return ['body' => $complete && $depth < 8 ? self::body($mime, $body, $depth) : null, 'headers' => $headers];
    }

    private static function parts(string $message): ?array
    {
        $parts = explode("\r\n\r\n", $message, 2);
        if (count($parts) !== 2) {
            return null;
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

        return [$body, $headers, $mime];
    }

    private static function body(array $mime, string $body, int $depth): ?array
    {
        foreach ($mime as $values) {
            if (count($values) !== 1) {
                return null;
            }
        }
        $type = $mime['content-type'][0] ?? 'text/plain';
        $disposition = $mime['content-disposition'][0] ?? 'inline';
        if (preg_match('/;\s*name(?:\*[\d*]*)?\s*=/i', $type) || ! preg_match('/^inline\s*$/iD', $disposition)) {
            return null;
        }

        if (preg_match('/^multipart\/(mixed|alternative|related)(?:\s*;|\s*$)/i', $type, $multipart)) {
            return self::multipart($type, $body, $depth, strtolower($multipart[1]) === 'related');
        }
        if (! preg_match('/^text\/(plain|html)(?:\s*;|\s*$)/i', $type, $text)) {
            return null;
        }

        $decoded = self::decode($mime, $body);
        if ($decoded === null) {
            return null;
        }

        preg_match('/;\s*charset\s*=\s*"?([a-z0-9_-]{1,30})"?\s*(?:;|$)/i', $type, $charset);
        $encoding = match (strtolower($charset[1] ?? 'utf-8')) {
            'us-ascii', 'ascii', 'utf-8', 'utf8' => 'UTF-8',
            'iso-8859-1', 'latin1' => 'ISO-8859-1',
            'windows-1252' => 'Windows-1252',
            default => null,
        };

        if ($encoding === null) {
            return null;
        }
        $converted = str_replace("\x00", '', mb_convert_encoding($decoded, 'UTF-8', $encoding));

        $isHtml = strtolower($text[1]) === 'html';
        $rendered = $isHtml ? HtmlMessageText::read($converted) : $converted;

        return $rendered === null ? null : ['text' => $rendered, 'html' => $isHtml];
    }

    private static function multipart(string $type, string $body, int $depth, bool $related): ?array
    {
        $htmlText = null;
        foreach (self::segments($type, $body) ?? [] as $part) {
            $parsed = self::entity($part, $depth + 1);
            if ($related) {
                return $parsed['body'];
            }
            if ($parsed['body'] === null) {
                continue;
            }
            if (! $parsed['body']['html']) {
                return $parsed['body'];
            }
            $htmlText ??= $parsed['body'];
        }

        return $htmlText;
    }

    private static function segments(string $type, string $body): ?array
    {
        if (! preg_match('/;\s*boundary\s*=\s*(?:"([ -~]{1,70})"|([^\s;"]{1,70}))\s*(?:;|$)/i', $type, $matches)) {
            return null;
        }
        $boundary = preg_quote($matches[1] ?: $matches[2], '~');
        preg_match_all('~^--'.$boundary.'(--)?[ \t]*(?:\r\n|$)~m', $body, $delimiters, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        if (count($delimiters) < 2 || count($delimiters) > 33 || ! isset(end($delimiters)[1])) {
            return null;
        }

        $parts = [];
        foreach (array_slice($delimiters, 0, -1) as $index => $opening) {
            if (isset($opening[1])) {
                return null;
            }
            $start = $opening[0][1] + strlen($opening[0][0]);
            $part = substr($body, $start, $delimiters[$index + 1][0][1] - $start);
            $parts[] = str_ends_with($part, "\r\n") ? substr($part, 0, -2) : $part;
        }

        return $parts;
    }

    private static function decode(array $mime, string $body): ?string
    {
        $decoded = match (strtolower(trim($mime['content-transfer-encoding'][0] ?? '7bit'))) {
            '7bit', '8bit', 'binary' => $body,
            'base64' => base64_decode($body, true),
            'quoted-printable' => quoted_printable_decode($body),
            default => null,
        };

        return is_string($decoded) ? $decoded : null;
    }

    public static function attachments(string $message): array
    {
        return strlen($message) < self::LIMIT ? self::attachedParts($message, 0) : [];
    }

    private static function attachedParts(string $message, int $depth): array
    {
        if ($depth >= 8) {
            return [];
        }
        [$body, , $mime] = self::parts($message) ?? ['', [], []];
        foreach ($mime as $values) {
            if (count($values) !== 1) {
                return [];
            }
        }
        $disposition = $mime['content-disposition'][0] ?? 'inline';
        $type = $mime['content-type'][0] ?? 'text/plain';
        if (preg_match('/^attachment(?:\s*;|\s*$)/i', $disposition)) {
            if (preg_match('~^(?:multipart|message)/~i', $type) || ! preg_match('/;\s*filename\s*=\s*(?:"([^"\r\n]{1,180})"|([^\s;"]{1,180}))\s*(?:;|$)/i', $disposition, $name)) {
                return [];
            }
            $contents = self::decode($mime, $body);

            return $contents === null || $contents === '' ? [] : [['name' => $name[1] ?: $name[2], 'contents' => $contents]];
        }
        if (! preg_match('/^multipart\/(?:mixed|alternative)(?:\s*;|\s*$)/i', $type)
            || ! preg_match('/^inline\s*$/iD', $disposition)) {
            return [];
        }

        $files = [];
        foreach (self::segments($type, $body) ?? [] as $part) {
            array_push($files, ...self::attachedParts($part, $depth + 1));
        }

        return $files;
    }
}
