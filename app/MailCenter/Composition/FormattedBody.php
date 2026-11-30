<?php

declare(strict_types=1);

namespace App\MailCenter\Composition;

use App\MailCenter\Mailbox\HtmlMessageText;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

final class FormattedBody
{
    private const ELEMENTS = [
        'p', 'em', 'strong', 'blockquote', 'code', 'pre', 'hr', 'br',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'a',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
    ];

    private readonly MarkdownConverter $markdown;

    public function __construct()
    {
        $environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            'max_delimiters_per_line' => 500,
        ]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new TableExtension);
        $this->markdown = new MarkdownConverter($environment);
    }

    public function render(string $source, bool $activeLinks = true): string
    {
        $document = new DOMDocument;
        $html = (string) $this->markdown->convert($source);
        $document->loadHTML('<meta charset="utf-8"><body>'.$html.'</body>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return $this->children($document->getElementsByTagName('body')->item(0), $activeLinks);
    }

    public function text(string $html): ?string
    {
        $withLinkTargets = preg_replace('~<a href="([^"]+)">(.*?)</a>~s', '$2 ($1)', $html) ?? '';

        $withCellSeparators = preg_replace('~(</t[dh]>)\s*(<t[dh]\b)~', '$1 | $2', $withLinkTargets) ?? '';

        return HtmlMessageText::read($withCellSeparators);
    }

    public function appendSignature(string $html, ?string $signature): string
    {
        return filled($signature) ? $html.'<p dir="auto">'.nl2br(e($signature), false).'</p>' : $html;
    }

    private function children(?DOMNode $node, bool $activeLinks): string
    {
        $html = '';
        foreach ($node?->childNodes ?? [] as $child) {
            if ($child instanceof DOMText) {
                $html .= e($child->data);
            } elseif ($child instanceof DOMElement) {
                $html .= $this->element($child, $activeLinks);
            }
        }

        return $html;
    }

    private function element(DOMElement $element, bool $activeLinks): string
    {
        $tag = $element->tagName;
        if (! in_array($tag, self::ELEMENTS, true)) {
            // Preserve image descriptions as text without embedding or fetching images.
            return $tag === 'img' ? e($element->getAttribute('alt')) : '';
        }
        if ($tag === 'hr' || $tag === 'br') {
            return '<'.$tag.'>';
        }
        $content = $this->children($element, $activeLinks);
        if ($tag === 'a') {
            $href = $element->getAttribute('href');
            if (! $activeLinks || ! $this->allowsLink($href)) {
                return $content;
            }

            return '<a href="'.e($href).'">'.$content.'</a>';
        }
        $attributes = match ($tag) {
            'ol' => ctype_digit($element->getAttribute('start')) ? ' start="'.e($element->getAttribute('start')).'"' : '',
            'p', 'li', 'blockquote', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'td', 'th' => ' dir="auto"',
            default => '',
        };

        return '<'.$tag.$attributes.'>'.$content.'</'.$tag.'>';
    }

    private function allowsLink(string $href): bool
    {
        if (preg_match('~[\x00-\x20\x7f\\\\]~', $href) || ! preg_match('~^https?://~i', $href)) {
            return false;
        }
        $url = parse_url($href);

        return is_array($url) && filled($url['host'] ?? null) && ! isset($url['user']) && ! isset($url['pass']);
    }
}
