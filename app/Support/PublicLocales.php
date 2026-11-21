<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\ResearchPublication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class PublicLocales
{
    public static function labels(): array
    {
        return ['en' => 'English', 'ar' => 'العربية', 'tr' => 'Türkçe', 'ru' => 'Русский', 'de' => 'Deutsch', 'it' => 'Italiano', 'es' => 'Español'];
    }

    public static function coverage(string $locale): int
    {
        if (in_array($locale, ['en', 'ar'], true)) {
            return 100;
        }
        $path = lang_path($locale.'.json');
        if (! is_file($path)) {
            return 0;
        }
        $source = json_decode(file_get_contents(lang_path('public-source.json')), true, flags: JSON_THROW_ON_ERROR);
        $catalog = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $translated = count(array_filter($source, fn (string $key): bool => isset($catalog[$key]) && is_string($catalog[$key]) && trim($catalog[$key]) !== ''));

        return (int) floor(100 * $translated / count($source));
    }

    public static function available(): array
    {
        $enabled = Schema::hasTable('language_settings')
            ? DB::table('language_settings')->pluck('is_enabled', 'locale')->all() : [];

        return array_values(array_filter(array_keys(self::labels()), fn (string $locale): bool => in_array($locale, ['en', 'ar'], true)
            || (self::coverage($locale) === 100 && ($enabled[$locale] ?? true))));
    }

    // Owner-created project prose has no translation fields. Never advertise
    // a foreign-language alternate for content that has not been translated.
    public static function forPath(string $path): array
    {
        if (ResearchPublication::corporate() && $path === '/research') {
            return ['en', 'ar'];
        }
        if (ResearchPublication::corporate() && preg_match('~^/research/([a-z0-9-]+)(?:/cover)?$~D', $path, $matches) && Schema::hasTable('research_publications')) {
            return ResearchPublication::visible()->where('slug', $matches[1])->pluck('locale')->all();
        }
        if (str_starts_with($path, '/our-work/') && ! array_key_exists(substr($path, strlen('/our-work/')), config('project-showcase', []))) {
            return ['en', 'ar'];
        }

        return self::available();
    }

    public static function suffix(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'en' ? '' : '?lang='.$locale;
    }

    public static function openGraphLocale(): string
    {
        return ['en' => 'en_US', 'ar' => 'ar_AR', 'tr' => 'tr_TR', 'ru' => 'ru_RU', 'de' => 'de_DE', 'it' => 'it_IT', 'es' => 'es_ES'][app()->getLocale()] ?? 'en_US';
    }
}
