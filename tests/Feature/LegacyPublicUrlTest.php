<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class LegacyPublicUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_locale_home_pages_redirect_to_their_canonical_language(): void
    {
        foreach (['en', 'ar', 'tr', 'ru', 'de', 'it', 'es'] as $locale) {
            $query = $locale === 'en' ? '' : '?lang='.$locale;

            $this->get('/'.$locale.'/')->assertStatus(301)
                ->assertRedirect('https://nexvary.com/'.$query);
        }
    }

    public function test_legacy_aliases_keep_tracking_parameters_and_use_the_locale_in_the_path(): void
    {
        $this->get('/ar/contact/?utm_source=archive&lang=es')->assertStatus(301)
            ->assertRedirect('https://nexvary.com/contact?utm_source=archive&lang=ar');
        $this->head('/en/company/')->assertStatus(301)
            ->assertRedirect('https://nexvary.com/about');
        $this->get('/scan/?lang=en&utm_source=archive')->assertStatus(301)
            ->assertRedirect('https://nexvary.com/safescan?utm_source=archive');
    }

    public function test_unmapped_pages_and_disabled_locales_return_not_found(): void
    {
        DB::table('language_settings')->updateOrInsert(
            ['locale' => 'it'],
            ['label' => 'Italiano', 'is_rtl' => false, 'is_enabled' => false, 'completion_percent' => 100],
        );

        foreach (['/ar/industries/', '/es/solutions/', '/de/intelligence/', '/news/', '/it/contact/', '/fr/'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }
}
