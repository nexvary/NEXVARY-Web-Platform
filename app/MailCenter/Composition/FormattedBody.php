<?php

declare(strict_types=1);

namespace App\MailCenter\Composition;

use App\MailCenter\Mailbox\HtmlMessageText;
use App\Models\MailDraft;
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
        'p', 'em', 'strong', 'u', 'blockquote', 'code', 'pre', 'hr', 'br',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'a',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
    ];

    private const DIRECTIONAL = ['p', 'li', 'blockquote', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'td', 'th'];

    private const ALIGNABLE = ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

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
        return $this->sanitize((string) $this->markdown->convert($source), $activeLinks);
    }

    public function draftHtml(MailDraft $draft, bool $activeLinks = true): ?string
    {
        return match ($draft->body_format) {
            MailDraft::FORMATTED => $this->render($draft->body ?? '', $activeLinks),
            MailDraft::RICH_TEXT => $this->sanitize($draft->body ?? '', $activeLinks, emailStyles: $activeLinks),
            default => null,
        };
    }

    public function sanitize(string $html, bool $activeLinks = true, bool $emailStyles = false): string
    {
        $document = new DOMDocument;
        $document->loadHTML('<meta charset="utf-8"><body>'.$html.'</body>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return $this->children($document->getElementsByTagName('body')->item(0), $activeLinks, $emailStyles);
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

    private function children(?DOMNode $node, bool $activeLinks, bool $emailStyles, int $depth = 0): string
    {
        if ($depth > 40) {
            return '';
        }
        $html = '';
        foreach ($node?->childNodes ?? [] as $child) {
            if ($child instanceof DOMText) {
                $html .= e($child->data);
            } elseif ($child instanceof DOMElement) {
                $html .= $this->element($child, $activeLinks, $emailStyles, $depth + 1);
            }
        }

        return $html;
    }

    private function element(DOMElement $element, bool $activeLinks, bool $emailStyles, int $depth): string
    {
        $tag = match ($element->tagName) {
            'b' => 'strong',
            'i' => 'em',
            default => $element->tagName,
        };
        if ($tag === 'span' || $tag === 'div') {
            return $this->children($element, $activeLinks, $emailStyles, $depth);
        }
        if (! in_array($tag, self::ELEMENTS, true)) {
            // Preserve image descriptions as text without embedding or fetching images.
            return $tag === 'img' ? e($element->getAttribute('alt')) : '';
        }
        if ($tag === 'hr' || $tag === 'br') {
            return '<'.$tag.'>';
        }
        $content = $this->children($element, $activeLinks, $emailStyles, $depth);
        if ($tag === 'a') {
            $href = $element->getAttribute('href');
            if (! $activeLinks || ! $this->allowsLink($href)) {
                return $content;
            }

            return '<a href="'.e($href).'">'.$content.'</a>';
        }
        $attributes = in_array($tag, self::DIRECTIONAL, true) ? ' dir="auto"' : '';
        if ($tag === 'ol' && ctype_digit($element->getAttribute('start'))) {
            $attributes .= ' start="'.e($element->getAttribute('start')).'"';
        }
        $styles = [];
        if (in_array($tag, self::ALIGNABLE, true)) {
            $design = $element->getAttribute('data-mail-design');
            if (isset(TemplateDesign::STYLES[$design]) && config('nexvary.edition') === 'mail-center') {
                $styles[] = TemplateDesign::STYLES[$design];
                if (! $emailStyles) {
                    $attributes .= ' data-mail-design="'.$design.'"';
                }
            }
            $alignment = $element->getAttribute('data-mail-alignment');
            if ($alignment === '' && preg_match('/(?:^|;)\s*text-align\s*:\s*(left|center|right|justify)\s*(?:;|$)/i', $element->getAttribute('style'), $match)) {
                $alignment = strtolower($match[1]);
            }
            if (in_array($alignment, ['left', 'center', 'right', 'justify'], true)) {
                $styles[] = 'text-align: '.$alignment;
                if (! $emailStyles) {
                    $attributes .= ' data-mail-alignment="'.$alignment.'"';
                }
            }
        }

        if ($emailStyles && $styles !== []) {
            $attributes .= ' style="'.implode(';', $styles).'"';
        }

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
