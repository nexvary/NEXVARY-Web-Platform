<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Support\Brand;
use App\Support\ReleaseUpdater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class WhiteLabelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['white-label.enabled' => true, 'white-label.name' => 'Atlas Systems', 'white-label.origin' => 'https://atlas.example']);
    }

    private function owner(string $role = 'owner'): User
    {
        return User::query()->create(['name' => 'Owner', 'email' => $role.'@atlas.example', 'password' => 'example-password-1234', 'is_admin' => true, 'role' => $role, 'email_verified_at' => now()]);
    }

    private function identity(): array
    {
        return [...collect(Brand::profile())->except(['enabled', 'logo', 'hero'])->all(), 'name' => 'Orion Labs', 'legal_name' => 'Orion Limited', 'origin' => 'https://orion.example', 'email' => 'hello@orion.example', 'index_public_pages' => true];
    }

    public function test_public_surface_is_isolated_in_both_directions_with_unique_metadata(): void
    {
        $titles = [];
        foreach (array_keys(Brand::paths()) as $path) {
            foreach (['en', 'ar'] as $locale) {
                $response = $this->get($path.($locale === 'ar' ? '?lang=ar' : ''))->assertOk();
                $html = $response->getContent();
                $this->assertStringNotContainsStringIgnoringCase('nexvary', $html);
                $this->assertStringNotContainsString('نيكسفاري', $html);
                $this->assertStringNotContainsString('/assets/corporate/', $html);
                $this->assertStringContainsString('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', $html);
                $this->assertSame(1, substr_count($html, '<title>'));
                $this->assertSame(1, substr_count($html, 'name="description"'));
                $this->assertSame(1, substr_count($html, 'rel="canonical"'));
                $this->assertStringContainsString('href="https://atlas.example'.$path.($locale === 'ar' ? '?lang=ar' : '').'"', $html);
                preg_match('~<title>(.*?)</title>~', $html, $match);
                $titles[] = $match[1];
            }
        }
        $this->assertCount(count($titles), array_unique($titles));
    }

    public function test_owner_edits_identity_uploads_and_content_without_touching_template_files(): void
    {
        Storage::fake('local');
        $owner = $this->owner();
        $this->actingAs($owner)->post('/secure-control/branding', [...$this->identity(), 'logo_file' => UploadedFile::fake()->image('logo.png', 200, 200), 'hero_file' => UploadedFile::fake()->image('hero.jpg', 900, 600)])->assertSessionHasNoErrors()->assertRedirect();
        $brand = Brand::profile();
        Storage::disk('local')->assertExists('branding/'.basename($brand['logo']));
        $this->get($brand['logo'])->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($owner)->post('/secure-control/branding/page', ['path' => '/', 'locale' => 'en', 'title' => 'Orion | Research', 'description' => 'Research by Orion Labs.', 'heading' => 'Our research', 'body' => '<script>alert(1)</script>'])->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertSee('Orion | Research')->assertSee('Orion Labs')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('https://orion.example/', false)->assertDontSee('nexvary.com');
        $this->get('/robots.txt')->assertSee('Sitemap: https://orion.example/sitemap.xml', false);
    }

    public function test_untranslated_languages_are_not_advertised_until_actual_content_is_saved(): void
    {
        $this->get('/?lang=de')->assertRedirect('/');
        $this->get('/')->assertDontSee('hreflang="de"', false);
        $this->actingAs($this->owner())->post('/secure-control/branding/page', ['path' => '/', 'locale' => 'de', 'title' => 'Atlas Forschung', 'description' => 'Forschung bei Atlas.', 'heading' => 'Forschung', 'body' => 'Unsere Forschung.'])->assertSessionHasNoErrors();
        $this->get('/?lang=de')->assertOk()->assertSee('lang="de"', false)->assertSee('Unsere Forschung.');
        $this->get('/about')->assertDontSee('hreflang="de"', false);
    }

    public function test_new_installation_is_noindex_and_contains_no_company_sitemap_entries(): void
    {
        $this->get('/')->assertSee('noindex,nofollow');
        $this->get('/robots.txt')->assertSee("Disallow: /\n", false);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('<url>', false);
        $this->actingAs($this->owner())->get('/secure-control/updates')->assertNotFound();
        foreach (['/apps', '/our-work', '/safescan'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public function test_only_owner_can_change_identity_and_unsafe_input_is_rejected(): void
    {
        $this->actingAs($this->owner('editor'))->post('/secure-control/branding', $this->identity())->assertForbidden();
        $this->actingAs($this->owner())->post('/secure-control/branding', [...$this->identity(), 'accent' => 'red;display:none', 'origin' => 'https://user:pass@evil.example/path', 'facebook' => 'javascript:alert(1)'])->assertSessionHasErrors(['accent', 'origin', 'facebook']);
        $this->assertNull(DB::table('site_settings')->where('key', 'brand.name')->value('value'));
    }

    public function test_company_channel_cannot_fetch_or_install_in_independent_mode(): void
    {
        Http::fake();
        $updater = app(ReleaseUpdater::class);
        $this->assertFalse($updater->status()['configured']);
        foreach (['check', 'install', 'rollback'] as $method) {
            try {
                $method === 'install' ? $updater->install([]) : $updater->$method();
                $this->fail('Company updater must be disabled.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('disabled', $exception->getMessage());
            }
        }
        Http::assertNothingSent();
    }

    public function test_contact_form_keeps_delivery_to_own_database_and_locale(): void
    {
        $this->post('/contact?lang=ar', ['name' => 'Test', 'email' => 'test@atlas.example', 'reason' => 'general', 'preferred_contact' => 'email', 'message' => 'Please contact our office.'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('contact_requests', ['email' => 'test@atlas.example', 'locale' => 'ar']);
    }
}
