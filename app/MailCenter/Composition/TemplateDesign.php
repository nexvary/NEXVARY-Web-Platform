<?php

declare(strict_types=1);

namespace App\MailCenter\Composition;

final class TemplateDesign
{
    public const STYLES = [
        'banner' => 'padding:16px;background-color:#17354f;color:#ffffff',
        'callout' => 'padding:12px;border:1px solid #527895;background-color:#eaf1f6;color:#17354f',
        'section' => 'padding:6px 0;border-bottom:2px solid #527895',
        'note' => 'padding:10px 12px;background-color:#f3f4f6;color:#243549',
    ];

    public function catalog(string $category, string $subject, string $body): string
    {
        $parts = preg_split('/(?<=[.!?؟])\s+/u', trim($body), -1, PREG_SPLIT_NO_EMPTY);
        $lead = e(array_shift($parts) ?? $body);
        $detail = e(implode(' ', $parts));
        $title = e($subject);
        $paragraph = $detail === '' ? '' : '<p>'.$detail.'</p>';
        $divider = $detail === '' ? '' : '<hr>'.$paragraph;
        $bullets = $parts === [] ? '' : '<ul><li>'.implode('</li><li>', array_map(e(...), $parts)).'</li></ul>';
        $steps = $parts === [] ? '' : '<ol><li>'.implode('</li><li>', array_map(e(...), $parts)).'</li></ol>';
        $callout = '<p data-mail-design="callout">'.$lead.'</p>';
        $note = '<p data-mail-design="note">'.$lead.'</p>';
        $quote = '<blockquote><p>'.$lead.'</p></blockquote>';
        $intro = '<p>'.$lead.'</p>';

        [$heading, $blocks] = match ($category) {
            'business' => ['banner', $callout.$bullets],
            'personal' => ['section', $intro.$divider],
            'scientific' => ['section', $quote.$bullets],
            'research' => ['banner', $intro.$steps],
            'academic' => ['section', $note.$steps],
            'partnership' => ['banner', $quote.$paragraph],
            'support' => ['section', $callout.$steps],
            'collaboration' => ['banner', $intro.$bullets],
            'follow_up' => ['section', $note.$divider],
            'meeting' => ['banner', $note.$bullets],
            'university' => ['section', $callout.$paragraph],
            'research_center' => ['banner', $quote.$divider],
            'international' => ['banner', $callout.$divider],
        };

        return '<h2 data-mail-design="'.$heading.'">'.$title.'</h2>'.$blocks;
    }
}
