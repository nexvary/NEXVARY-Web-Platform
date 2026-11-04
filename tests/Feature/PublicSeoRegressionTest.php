<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\PublicLocales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class PublicSeoRegressionTest extends TestCase
{
    use RefreshDatabase;

    private const PATHS = ['/', '/services', '/about', '/contact', '/privacy', '/terms',
        '/research', '/cybersecurity', '/artificial-intelligence', '/our-work', '/apps', '/safescan'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_all_public_metadata_is_unique_within_each_language(): void
    {
        foreach (array_keys(PublicLocales::labels()) as $locale) {
            $titles = $descriptions = [];
            foreach (self::PATHS as $path) {
                $html = $this->get($path.PublicLocales::suffix($locale))->assertOk()->getContent();
                preg_match('/<title>(.*?)<\/title>/s', $html, $title);
                preg_match('/<meta name="description" content="([^"]+)"/', $html, $description);
                $this->assertNotEmpty($title[1] ?? '', $path);
                $this->assertNotEmpty($description[1] ?? '', $path);
                $titles[] = html_entity_decode($title[1]);
                $descriptions[] = html_entity_decode($description[1]);
                $canonical = 'https://nexvary.com'.$path.PublicLocales::suffix($locale);
                $this->assertStringContainsString('<link rel="canonical" href="'.$canonical.'">', $html);
                $this->assertStringContainsString('<meta name="twitter:title"', $html);
                $this->assertStringContainsString('hreflang="en" href="https://nexvary.com'.$path.'"', $html);
                $this->assertStringContainsString('hreflang="ar" href="https://nexvary.com'.$path.'?lang=ar"', $html);
            }
            $this->assertCount(count(self::PATHS), array_unique($titles), 'Duplicate titles: '.$locale);
            $this->assertCount(count(self::PATHS), array_unique($descriptions), 'Duplicate descriptions: '.$locale);
        }
    }

    public function test_public_language_does_not_depend_on_session_or_tracking_query(): void
    {
        foreach (['/', '/services', '/research', '/our-work'] as $path) {
            $this->withSession(['locale' => 'ar'])->get($path)
                ->assertOk()->assertSee('<html lang="en" dir="ltr">', false);
            $this->withSession(['locale' => 'tr'])->get($path.'?lang=ar&utm_source=audit')
                ->assertOk()->assertSee('<html lang="ar" dir="rtl">', false);
            $this->withSession(['locale' => 'ar'])->get($path.'?lang=de')
                ->assertOk()->assertSee('<html lang="de" dir="ltr">', false);
        }
    }

    public function test_sitemap_has_only_successful_self_canonical_language_urls_and_reciprocal_alternates(): void
    {
        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
        $this->assertNotFalse($xml);
        $seen = [];
        foreach ($xml->url as $entry) {
            $url = (string) $entry->loc;
            $this->assertStringStartsWith('https://nexvary.com/', $url);
            $this->assertNotContains($url, $seen);
            $seen[] = $url;
            $target = substr($url, strlen('https://nexvary.com'));
            $this->get($target)->assertOk()->assertSee('<link rel="canonical" href="'.$url.'">', false);
            $links = $entry->children('http://www.w3.org/1999/xhtml')->link;
            $this->assertCount(count(PublicLocales::forPath(parse_url($url, PHP_URL_PATH))) + 1, $links);
            $base = strtok($url, '?');
            $expected = ['x-default' => $base];
            foreach (PublicLocales::forPath(parse_url($url, PHP_URL_PATH)) as $locale) {
                $expected[$locale] = $base.PublicLocales::suffix($locale);
            }
            foreach ($links as $link) {
                $attrs = $link->attributes();
                $this->assertSame($expected[(string) $attrs['hreflang']], (string) $attrs['href']);
            }
        }
        $this->assertGreaterThanOrEqual(count(self::PATHS) * 2, count($seen));
    }

    public function test_showcase_titles_and_descriptions_are_localized(): void
    {
        $en = $this->get('/our-work/nexvary-foodguard')->assertOk()->getContent();
        $ar = $this->get('/our-work/nexvary-foodguard?lang=ar')->assertOk()->getContent();
        foreach (['title' => '/<title>(.*?)<\/title>/s', 'description' => '/<meta name="description" content="([^"]+)"/'] as $field => $pattern) {
            preg_match($pattern, $en, $english);
            preg_match($pattern, $ar, $arabic);
            $this->assertNotSame($english[1], $arabic[1], $field);
        }
    }

    public function test_database_project_metadata_differs_between_languages(): void
    {
        DB::table('portfolio_apps')->insert([
            'slug' => 'audit-published-project', 'name' => 'Audit Published Project',
            'summary' => 'An owner-published project summary for validating localized metadata.',
            'platform' => 'Web', 'category' => 'Software', 'distribution_mode' => 'showcase',
            'is_published' => true, 'download_enabled' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $en = $this->get('/our-work/audit-published-project')->assertOk()->getContent();
        $ar = $this->get('/our-work/audit-published-project?lang=ar')->assertOk()->getContent();
        preg_match('/<meta name="description" content="([^"]+)"/', $en, $english);
        preg_match('/<meta name="description" content="([^"]+)"/', $ar, $arabic);
        $this->assertNotSame($english[1], $arabic[1]);
        $this->assertStringContainsString('تعرف على مشروع', $arabic[1]);
        $this->assertStringContainsString('"inLanguage":"ar"', $ar);
        $this->assertStringContainsString('https://nexvary.com/our-work/audit-published-project?lang=ar', $ar);
    }

    public function test_legacy_english_alias_redirects_and_language_switch_uses_canonical_url(): void
    {
        $this->get('/services?lang=en')->assertStatus(301)->assertRedirect(url('/services'));
        $this->get('/services?lang=en&utm_source=audit')->assertStatus(301)
            ->assertRedirect(url('/services').'?utm_source=audit');
        $this->get('/services?lang=ar')->assertOk()
            ->assertSee('href="/services" lang="en" hreflang="en"', false);
    }

    public function test_unknown_public_url_returns_404(): void
    {
        $this->get('/audit-nonexistent-page-20261103')->assertNotFound();
        $this->get('/our-work/audit-unpublished')->assertNotFound();
    }
}
