<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Support\PublicLocales;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class PublicLocalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipped_locales_render_translated_content_metadata_and_links(): void
    {
        $this->withoutVite();
        $source = json_decode(file_get_contents(lang_path('public-source.json')), true, flags: JSON_THROW_ON_ERROR);
        $paths = ['/', '/about', '/services', '/research', '/cybersecurity', '/artificial-intelligence', '/contact', '/privacy', '/terms', '/apps', '/safescan', '/our-work'];
        foreach (array_keys(config('project-showcase')) as $slug) {
            $paths[] = '/our-work/'.$slug;
        }
        foreach (['tr', 'ru', 'de', 'it', 'es'] as $locale) {
            self::assertSame(100, PublicLocales::coverage($locale));
            $catalog = json_decode(file_get_contents(lang_path($locale.'.json')), true, flags: JSON_THROW_ON_ERROR);
            foreach ($paths as $path) {
                $html = $this->withSession(['locale' => 'ar'])->get($path.'?lang='.$locale)->assertOk()->getContent();
                self::assertStringContainsString('<html lang="'.$locale.'" dir="ltr">', $html);
                self::assertStringContainsString('<link rel="canonical" href="https://nexvary.com'.$path.'?lang='.$locale.'">', $html);
                $dom = new DOMDocument;
                @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
                $xpath = new DOMXPath($dom);
                $texts = [];
                foreach ($xpath->query('//text()[not(ancestor::script) and not(ancestor::style) and not(ancestor::svg) and not(ancestor::*[@lang="en"])] | //meta[@name="description"]/@content | //img/@alt | //@aria-label') as $node) {
                    $texts[] = trim(preg_replace('/\s+/u', ' ', $node->nodeValue));
                }
                foreach ($source as $key) {
                    if ($catalog[$key] !== $key) {
                        self::assertNotContains($key, $texts, "$locale $path has untranslated text: $key");
                    }
                }
                foreach ($xpath->query('//main//a[starts-with(@href,"/") and not(ancestor::*[@lang="en"])]') as $link) {
                    self::assertStringContainsString('?lang='.$locale, $link->getAttribute('href'), "$locale $path loses language");
                }
            }
        }
    }

    public function test_language_toggle_changes_actual_public_availability_and_ignores_manual_percentages(): void
    {
        $this->withoutVite();
        $owner = User::query()->create(['name' => 'Locale Test', 'email' => 'locale@example.test', 'password' => 'test-only-password', 'email_verified_at' => now(), 'is_admin' => true, 'role' => 'owner']);
        DB::table('language_settings')->where('locale', 'de')->update(['completion_percent' => 1]);
        self::assertSame(100, PublicLocales::coverage('de'));
        $this->actingAs($owner)->post('/secure-control/languages/de', ['is_enabled' => false, 'completion_percent' => 99])->assertRedirect();
        $html = $this->get('/services')->assertOk()->getContent();
        self::assertStringNotContainsString('hreflang="de"', $html);
        $this->get('/services?lang=de')->assertRedirect(url('/services'));
        self::assertStringNotContainsString('hreflang="de"', $this->get('/sitemap.xml')->getContent());
        $this->actingAs($owner)->post('/secure-control/languages/de', ['is_enabled' => true])->assertRedirect();
        $this->get('/services?lang=de')->assertOk()->assertSee('Technologie');
        $this->actingAs($owner)->post('/secure-control/languages/en', ['is_enabled' => false])->assertSessionHasErrors('is_enabled');
    }

    public function test_owner_prose_has_no_untranslated_foreign_alternate(): void
    {
        $this->withoutVite();
        DB::table('portfolio_apps')->insert(['slug' => 'owner-prose', 'name' => 'Owner Project', 'summary' => 'Owner supplied English prose.', 'platform' => 'Web', 'category' => 'Software', 'distribution_mode' => 'showcase', 'is_published' => true, 'download_enabled' => false, 'created_at' => now(), 'updated_at' => now()]);
        $this->get('/our-work/owner-prose?lang=es')->assertRedirect(url('/our-work/owner-prose'));
        $this->get('/our-work/owner-prose')->assertOk()->assertDontSee('hreflang="es"', false);
        self::assertSame(['en', 'ar'], PublicLocales::forPath('/our-work/owner-prose'));
    }

    public function test_contact_submission_uses_selected_language_and_localized_validation(): void
    {
        $this->withoutVite();
        $this->get('/services?lang%5B%5D=de')->assertOk()->assertSee('<html lang="en" dir="ltr">', false);
        $this->get('/contact?lang=tr')->assertOk()->assertSee('action="/contact?lang=tr"', false);
        $this->from('/contact?lang=tr')->post('/contact?lang=tr', [])->assertSessionHasErrors(['name' => 'ad soyad alanı zorunludur.']);
        $this->post('/contact?lang=tr', ['name' => 'Test User', 'email' => 'visitor@example.test', 'reason' => 'general', 'preferred_contact' => 'email', 'message' => 'A test contact message.'])->assertRedirect();
        $this->assertDatabaseHas('contact_requests', ['email' => 'visitor@example.test', 'locale' => 'tr']);
    }
}
