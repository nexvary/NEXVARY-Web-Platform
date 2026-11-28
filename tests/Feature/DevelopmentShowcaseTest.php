<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class DevelopmentShowcaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_projects_are_localized_crawlable_and_never_downloadable(): void
    {
        $this->withoutVite();
        foreach (['en', 'ar'] as $locale) {
            $suffix = $locale === 'ar' ? '?lang=ar' : '';
            $catalog = $this->get('/our-work'.$suffix)->assertOk();
            foreach (config('project-showcase') as $slug => $project) {
                $catalog->assertSee($project['name']);
                $this->get('/our-work/'.$slug.$suffix)->assertOk()
                    ->assertSee($locale === 'ar' ? 'قيد التطوير' : 'In Development')
                    ->assertDontSee('/download', false)
                    ->assertDontSee('github.com/nexvary/NEXVARY-', false)
                    ->assertDontSee('softwareVersion', false);
                $this->get('/our-work/'.$slug.'/download')->assertNotFound();
                $this->get('/sitemap.xml')->assertSee('/our-work/'.$slug, false);
            }
        }
        $this->get('/')->assertDontSee('NEXVARY FoodGuard');
    }

    public function test_published_foodguard_showcase_supersedes_development_introduction(): void
    {
        $this->withoutVite();

        $summary = 'Review visible signs of spoilage on Android.';
        $screenshot = 'https://example.com/foodguard-catalog.png';
        DB::table('portfolio_apps')->insert([
            'name' => 'NEXVARY FoodGuard',
            'slug' => 'nexvary-foodguard',
            'platform' => 'Android',
            'summary' => $summary,
            'version' => '0.7.0-rc2',
            'screenshots' => $screenshot,
            'lifecycle_status' => 'Beta',
            'visibility' => 'public',
            'is_published' => true,
            'distribution_mode' => 'showcase',
            'download_enabled' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get('/our-work')->assertOk()->assertSee($summary);
        $this->get('/our-work/nexvary-foodguard')->assertOk()
            ->assertSee($summary)
            ->assertSee($screenshot)
            ->assertSee('0.7.0-rc2')
            ->assertDontSee('/our-work/nexvary-foodguard/download', false);
        $this->get('/our-work/nexvary-foodguard/download')->assertNotFound();
    }

    public function test_old_database_download_setting_cannot_override_showcase_policy(): void
    {
        $this->withoutVite();
        DB::table('portfolio_apps')->insert([
            'name' => 'Stale Recorder Entry', 'slug' => 'nexvary-recorder-studio',
            'platform' => 'Android', 'summary' => 'Old row',
            'is_published' => true, 'distribution_mode' => 'download',
            'download_enabled' => true, 'apk_url' => 'https://example.com/old.apk',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->get('/our-work')->assertOk()->assertDontSee('Stale Recorder Entry');
        $this->get('/our-work/nexvary-recorder-studio')->assertOk()->assertDontSee('old.apk');
        $this->get('/our-work/nexvary-recorder-studio/download')->assertNotFound();
        $this->assertDatabaseHas('portfolio_apps', ['slug' => 'nexvary-recorder-studio', 'downloads' => 0]);
    }
}
