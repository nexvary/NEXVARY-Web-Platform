<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\WhiteLabel\AccessPolicy;
use App\Services\WhiteLabel\LocalSeoAudit;
use App\Services\WhiteLabel\MonitoringSettings;
use App\Services\WhiteLabel\SiteOwnership;
use App\Support\Brand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class CorporateSiteToolsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['white-label.enabled' => false, 'nexvary.site_tools' => true]);
    }

    private function owner(string $role = 'owner'): User
    {
        return User::query()->create(['name' => 'Corporate owner', 'email' => uniqid('owner').'@example.test', 'password' => 'disposable-password-value', 'is_admin' => true, 'role' => $role, 'email_verified_at' => now()]);
    }

    public function test_corporate_owner_has_all_operational_panels_without_switching_public_identity(): void
    {
        Http::preventStrayRequests();
        $this->actingAs($this->owner());
        foreach (['seo-intelligence', 'security-center', 'visitor-analytics', 'integrations', 'site-assessment', 'system-health', 'structured-data'] as $path) {
            $this->get('/secure-control/'.$path.'?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('NEXVARY');
        }
        $this->get('/secure-control/branding')->assertForbidden();
        $this->get('/')->assertOk()->assertSee('NEXVARY INC')->assertSee('/assets/corporate/');
        $this->assertFalse(Brand::enabled());
        $this->assertSame('https://nexvary.com', Brand::profile()['origin']);
        Http::assertNothingSent();
    }

    public function test_shared_tools_still_require_owner_and_can_be_disabled(): void
    {
        $this->get('/secure-control/security-center')->assertRedirect();
        $this->actingAs($this->owner('admin'))->get('/secure-control/security-center')->assertForbidden();
        $this->actingAs($this->owner());
        config(['nexvary.site_tools' => false]);
        $this->get('/secure-control/security-center')->assertForbidden();
        $this->get('/')->assertOk();
    }

    public function test_corporate_audit_inspects_real_pages_all_locales_without_network(): void
    {
        Http::preventStrayRequests();
        // Portable edits must never become the audited corporate content.
        DB::table('site_settings')->insert(['key' => 'white_label.page.home.en', 'value' => json_encode(['title' => 'Unrelated customer', 'description' => 'Customer fixture', 'heading' => 'Customer fixture', 'body' => '']), 'is_secret' => false]);
        $request = app('request');
        $locale = app()->getLocale();
        $id = app(LocalSeoAudit::class)->run();
        $pages = json_decode(DB::table('white_label_seo_audits')->find($id)->pages, true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(array_sum(array_map(fn ($path) => count(Brand::locales($path)), array_keys(Brand::paths()))), $pages);
        $this->assertSame($request, app('request'));
        $this->assertSame($locale, app()->getLocale());
        foreach ($pages as $page) {
            $this->assertStringStartsWith('https://nexvary.com/', $page['url']);
            $checks = array_column($page['checks'], 'passed', 'code');
            $this->assertTrue($checks['canonical'], $page['url']);
            $this->assertTrue($checks['organization_schema'], $page['url']);
            $this->assertTrue($checks['internal_routes'], $page['url']);
        }
        Http::assertNothingSent();
    }

    public function test_saved_schema_is_visible_and_safely_encoded_on_real_corporate_page(): void
    {
        $this->actingAs($this->owner())->post('/secure-control/structured-data', [
            'path' => '/about', 'locale' => 'ar', 'type' => 'FAQPage', 'truthful' => '1',
            'faq' => [['question' => 'سؤال المالك', 'answer' => '<script>alert(1)</script>']],
        ])->assertRedirect();
        $this->get('/about?lang=ar')->assertOk()->assertSee('سؤال المالك')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/about')->assertOk()->assertDontSee('سؤال المالك');
    }

    public function test_corporate_verification_challenge_is_explicit_and_not_a_blanket_ownership_bypass(): void
    {
        $this->get('/.well-known/platform-verification.txt')->assertNotFound();
        DB::table('site_settings')->insert(['key' => 'white_label.ownership_token', 'value' => str_repeat('a', 64), 'is_secret' => true]);
        $this->get('/.well-known/platform-verification.txt')->assertOk()->assertContent(str_repeat('a', 64));
        $this->assertFalse(app(SiteOwnership::class)->verified());
    }

    public function test_corporate_scheduling_requires_opt_in_and_never_uses_customer_origin(): void
    {
        DB::table('site_settings')->insert(['key' => 'brand.origin', 'value' => 'https://customer.example', 'is_secret' => false]);
        $this->artisan('white-label:scheduled-checks')->assertExitCode(0);
        $this->assertDatabaseCount('white_label_scheduled_runs', 0);
        $this->assertSame('https://nexvary.com', Brand::profile()['origin']);
    }

    public function test_corporate_traffic_controls_and_privacy_notice_are_effective(): void
    {
        $settings = app(MonitoringSettings::class);
        $this->get('/about?token=never-store-me')->assertOk();
        $this->assertDatabaseCount('white_label_request_metrics', 0);
        $settings->save(['analytics' => true]);
        $this->get('/about?token=never-store-me')->assertOk()->assertSee('daily rotating IP hashes');
        $row = DB::table('white_label_request_metrics')->sole();
        $this->assertSame('/about', $row->surface);
        $this->assertStringNotContainsString('never-store-me', json_encode($row));
        $this->assertStringNotContainsString('127.0.0.1', json_encode($row));
        $this->withHeader('DNT', '1')->get('/about')->assertOk();
        $this->assertDatabaseCount('white_label_request_metrics', 1);
        app(AccessPolicy::class)->create('ip', 'block', '127.0.0.1', 'Corporate test', 1);
        $this->get('/')->assertForbidden();
        $this->get('/secure-access/login')->assertOk();
        $this->artisan('white-label:access-recover')->assertExitCode(0);
        $this->get('/')->assertOk();
    }
}
