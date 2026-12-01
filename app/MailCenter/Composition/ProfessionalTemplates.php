<?php

declare(strict_types=1);

namespace App\MailCenter\Composition;

final class ProfessionalTemplates
{
    public function __construct(private readonly TemplateDesign $design) {}

    /** @return array<string, array{category: string, en: array{subject: string, body: string, html: string}, ar: array{subject: string, body: string, html: string}}> */
    public function entries(): array
    {
        $entries = [];

        foreach (file(resource_path('mail-center/professional-templates.tsv'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            [$category, $id, $englishSubject, $englishBody, $arabicSubject, $arabicBody] = explode("\t", $line);
            $entries[$id] = [
                'category' => $category,
                'en' => ['subject' => $englishSubject, 'body' => $englishBody, 'html' => $this->design->catalog($category, $englishSubject, $englishBody)],
                'ar' => ['subject' => $arabicSubject, 'body' => $arabicBody, 'html' => $this->design->catalog($category, $arabicSubject, $arabicBody)],
            ];
        }

        return $entries;
    }
}
