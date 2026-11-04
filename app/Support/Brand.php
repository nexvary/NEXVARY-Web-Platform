<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class Brand
{
    public static function enabled(): bool
    {
        return (bool) config('white-label.enabled');
    }

    public static function profile(): array
    {
        if (! self::enabled()) {
            return ['enabled' => false, 'name' => 'NEXVARY', 'logo' => '/assets/corporate/seal-nav.webp'];
        }

        $defaults = [
            'enabled' => true, 'name' => config('white-label.name'), 'legal_name' => '',
            'origin' => rtrim((string) config('white-label.origin'), '/'),
            'tagline' => '', 'email' => '', 'phone' => '', 'fax' => '',
            'address' => '', 'jurisdiction' => '', 'logo' => config('white-label.logo'),
            'hero' => '', 'accent' => '#d6b66b', 'background' => '#0a0a0a',
            'facebook' => '', 'youtube' => '', 'x' => '',
        ];
        if (Schema::hasTable('site_settings')) {
            foreach (DB::table('site_settings')->where('key', 'like', 'brand.%')->pluck('value', 'key') as $key => $value) {
                $field = substr($key, 6);
                if (array_key_exists($field, $defaults) && $field !== 'enabled') {
                    $defaults[$field] = (string) $value;
                }
            }
        }

        return $defaults;
    }

    public static function paths(): array
    {
        return ['/' => ['Home', 'الرئيسية'], '/about' => ['Company', 'الشركة'],
            '/services' => ['Services', 'الخدمات'], '/research' => ['Research', 'الأبحاث'],
            '/contact' => ['Contact', 'تواصل معنا'], '/privacy' => ['Privacy Policy', 'سياسة الخصوصية'],
            '/terms' => ['Terms of Use', 'شروط الاستخدام']];
    }

    public static function page(string $path, string $locale): array
    {
        $key = self::pageKey($path, $locale);
        $stored = Schema::hasTable('site_settings') ? DB::table('site_settings')->where('key', $key)->value('value') : null;
        if (is_string($stored)) {
            return json_decode($stored, true, flags: JSON_THROW_ON_ERROR);
        }
        $name = self::profile()['name'];
        $label = self::paths()[$path][$locale === 'ar' ? 1 : 0];

        return ['title' => $label.' | '.$name,
            'description' => $locale === 'ar' ? $label.' — معلومات من '.$name.'.' : $label.' — information from '.$name.'.',
            'heading' => $path === '/' ? $name : $label, 'body' => ''];
    }

    public static function pageKey(string $path, string $locale): string
    {
        return 'white_label.page.'.($path === '/' ? 'home' : substr($path, 1)).'.'.$locale;
    }

    public static function locales(string $path): array
    {
        $locales = ['en', 'ar'];
        foreach (['tr', 'ru', 'de', 'it', 'es'] as $locale) {
            if (Schema::hasTable('site_settings') && DB::table('site_settings')->where('key', self::pageKey($path, $locale))->exists()) {
                $locales[] = $locale;
            }
        }

        return $locales;
    }
}
