<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Support\Brand;
use App\Support\PublicLocales;
use Illuminate\Support\Facades\DB;

final class StructuredData
{
    public const TYPES = ['LocalBusiness', 'SoftwareApplication', 'Product', 'Article', 'BreadcrumbList', 'FAQPage'];

    public function page(string $path, string $locale): ?array
    {
        $stored = DB::table('site_settings')->where('key', $this->key($path, $locale))->value('value');

        return $stored ? json_decode($stored, true, flags: JSON_THROW_ON_ERROR) : null;
    }

    public function save(string $path, string $locale, array $validated): void
    {
        $type = $validated['type'];
        $url = Brand::profile()['origin'].$path.PublicLocales::suffix($locale);
        $schema = ['@context' => 'https://schema.org', '@type' => $type, 'url' => $url];
        if (in_array($type, ['LocalBusiness', 'SoftwareApplication', 'Product', 'Article'], true)) {
            $schema['name'] = $validated['name'];
            $schema['description'] = $validated['description'];
        }
        if ($type === 'LocalBusiness') {
            $schema['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $validated['address'], 'addressLocality' => $validated['city'], 'addressCountry' => strtoupper($validated['country'])];
        } elseif ($type === 'SoftwareApplication') {
            $schema['applicationCategory'] = $validated['category'];
            $schema['operatingSystem'] = $validated['operating_system'];
        } elseif ($type === 'Article') {
            $schema['headline'] = $validated['name'];
            $schema['author'] = ['@type' => 'Person', 'name' => $validated['author']];
            $schema['datePublished'] = $validated['published'];
        } elseif ($type === 'BreadcrumbList') {
            $schema['itemListElement'] = [['@type' => 'ListItem', 'position' => 1, 'name' => $locale === 'ar' ? 'الرئيسية' : 'Home', 'item' => Brand::profile()['origin'].'/'.PublicLocales::suffix($locale)]];
            if ($path !== '/') {
                $schema['itemListElement'][] = ['@type' => 'ListItem', 'position' => 2, 'name' => Brand::page($path, $locale)['heading'], 'item' => $url];
            }
        } elseif ($type === 'FAQPage') {
            $schema['mainEntity'] = collect($validated['faq'])->filter(fn (array $item): bool => filled($item['question'] ?? null) && filled($item['answer'] ?? null))
                ->map(fn (array $item): array => ['@type' => 'Question', 'name' => $item['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']]])->values()->all();
        }
        DB::table('site_settings')->updateOrInsert(['key' => $this->key($path, $locale)], ['value' => json_encode($schema, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'is_secret' => false, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function remove(string $path, string $locale): void
    {
        DB::table('site_settings')->where('key', $this->key($path, $locale))->delete();
    }

    private function key(string $path, string $locale): string
    {
        return 'white_label.schema.'.($path === '/' ? 'home' : substr($path, 1)).'.'.$locale;
    }
}
