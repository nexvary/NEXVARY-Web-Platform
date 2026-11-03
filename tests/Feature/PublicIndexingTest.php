<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class PublicIndexingTest extends TestCase
{
    use RefreshDatabase;

    public function test_disabled_indexing_agrees_across_html_robots_and_sitemap(): void
    {
        $this->withoutVite();
        DB::table('site_settings')->updateOrInsert(['key' => 'seo.index_public_pages'], [
            'value' => '0', 'is_secret' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (['/', '/services?lang=ar', '/our-work/nexvary-foodguard'] as $path) {
            $this->get($path)->assertOk()->assertSee('<meta name="robots" content="noindex,nofollow">', false);
        }
        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->assertSee('Disallow: /');
        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent());
        $this->assertNotFalse($xml);
        $this->assertCount(0, $xml->url);
    }

    public function test_private_roots_are_excluded_from_enabled_robots(): void
    {
        $robots = $this->get('/robots.txt')->assertOk();
        foreach (['nexvary.admin_prefix', 'fortify.prefix'] as $key) {
            $robots->assertSee('Disallow: /'.trim((string) config($key), '/'));
        }
        $robots->assertSee('Sitemap: https://nexvary.com/sitemap.xml');
    }
}
