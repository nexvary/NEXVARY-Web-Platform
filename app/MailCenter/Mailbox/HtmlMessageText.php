<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use DOMDocument;
use DOMNode;
use DOMText;

final class HtmlMessageText
{
    public static function read(string $html): ?string
    {
        $document = new DOMDocument;
        if ($html === '' || ! $document->loadHTML('<meta charset="utf-8">'.mb_scrub($html, 'UTF-8'), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return null;
        }

        $text = self::extract($document, 0);
        $text = trim(preg_replace("/\n[ \t]*\n(?:[ \t]*\n)*/", "\n\n", $text) ?? '');

        return $text === '' ? null : mb_substr($text, 0, 100_000);
    }

    private static function extract(DOMNode $node, int $depth): string
    {
        if ($depth > 50 || in_array($node->nodeName, [
            'head', 'script', 'style', 'iframe', 'object', 'embed', 'template', 'svg', 'math', 'noscript', 'form',
        ], true)) {
            return '';
        }

        if ($node instanceof DOMText) {
            return preg_replace('/[\x00-\x20]+/', ' ', $node->data) ?? '';
        }

        $text = '';
        foreach ($node->childNodes as $child) {
            $text .= self::extract($child, $depth + 1);
        }

        return in_array($node->nodeName, ['p', 'br', 'div', 'li', 'tr', 'blockquote', 'h1', 'h2', 'h3', 'pre'], true)
            ? "\n".$text."\n" : $text;
    }
}
