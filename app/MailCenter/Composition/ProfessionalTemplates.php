<?php

declare(strict_types=1);

namespace App\MailCenter\Composition;

final class ProfessionalTemplates
{
    /** @return array<string, array{category: string, en: array{subject: string, body: string}, ar: array{subject: string, body: string}}> */
    public function entries(): array
    {
        $entries = [];

        foreach (file(resource_path('mail-center/professional-templates.tsv'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            [$category, $id, $englishSubject, $englishBody, $arabicSubject, $arabicBody] = explode("\t", $line);
            $entries[$id] = [
                'category' => $category,
                'en' => ['subject' => $englishSubject, 'body' => $englishBody],
                'ar' => ['subject' => $arabicSubject, 'body' => $arabicBody],
            ];
        }

        return $entries;
    }
}
