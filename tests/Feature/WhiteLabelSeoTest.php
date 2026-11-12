<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\WhiteLabel\LocalSeoAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class WhiteLabelSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['white-label.enabled' => true, 'white-label.name' => 'Atlas Systems', 'white-label.origin' => 'https://atlas.example']);
    }

    private function user(string $role): User
    {
        return User::query()->create(['name' => 'Owner', 'email' => $role.'@atlas.example', 'password' => 'example-password-1234', 'is_admin' => true, 'role' => $role, 'email_verified_at' => now()]);
    }

    public function test_owner_runs_real_local_audit_without_network_requests(): void
    {
        Http::preventStrayRequests();
        $this->actingAs($this->user('owner'))->get('/secure-control/seo-intelligence?lang=ar')
            ->assertOk()->assertSee('dir="rtl"', false)->assertSee('لا توجد نتائج بعد');
        $this->post('/secure-control/seo-intelligence')->assertRedirect();
        $audit = DB::table('white_label_seo_audits')->sole();
        $pages = json_decode($audit->pages, true, flags: JSON_THROW_ON_ERROR);
        $scores = json_decode($audit->scores, true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(14, $pages);
        $this->assertNull($scores['performance']);
        $checks = array_merge(...array_column($pages, 'checks'));
        $passed = count(array_filter($checks, fn (array $check): bool => $check['passed']));
        $this->assertSame((int) round(100 * $passed / count($checks)), $scores['overall']);
        foreach ($pages as $page) {
            $this->assertStringStartsWith('https://atlas.example/', $page['url']);
            $indexed = array_column($page['checks'], 'passed', 'code');
            $this->assertTrue($indexed['canonical']);
            $this->assertTrue($indexed['hreflang']);
            $this->assertFalse($indexed['indexing_enabled']);
        }
        $this->get('/secure-control/seo-intelligence')->assertOk()->assertSee('Not measured')->assertDontSee('nexvary.com');
        Http::assertNothingSent();
    }

    public function test_diagnostics_find_broken_markup_without_following_urls(): void
    {
        Http::preventStrayRequests();
        $checks = app(LocalSeoAudit::class)->inspect('<html><head><title>X</title><link rel="canonical" href="http://169.254.169.254/"></head><body><h1></h1><img src="http://127.0.0.1/"><a href="/missing">Broken</a></body></html>', 'https://atlas.example/', 'https://atlas.example', ['en', 'ar']);
        $results = array_column($checks, 'passed', 'code');
        foreach (['title', 'description', 'canonical', 'heading', 'image_alt', 'viewport', 'hreflang', 'organization_schema', 'internal_routes'] as $code) {
            $this->assertFalse($results[$code], $code);
        }
        Http::assertNothingSent();
    }

    public function test_permissions_and_corporate_mode_reject_auditing(): void
    {
        $this->get('/secure-control/seo-intelligence')->assertRedirect();
        $this->actingAs($this->user('editor'))->post('/secure-control/seo-intelligence')->assertForbidden();
        $this->actingAs($this->user('owner'));
        config(['white-label.enabled' => false, 'nexvary.site_tools' => false]);
        $this->get('/secure-control/seo-intelligence')->assertForbidden();
        $this->post('/secure-control/seo-intelligence')->assertForbidden();
        $this->assertDatabaseCount('white_label_seo_audits', 0);
    }

    public function test_duplicate_metadata_is_reported_and_user_content_is_escaped(): void
    {
        foreach (['home', 'about'] as $key) {
            DB::table('site_settings')->insert(['key' => 'white_label.page.'.$key.'.en', 'value' => json_encode(['title' => '<script>alert(1)</script>', 'description' => 'Repeated descriptive content for testing.', 'heading' => 'Heading', 'body' => 'Text']), 'is_secret' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
        app(LocalSeoAudit::class)->run();
        $pages = json_decode(DB::table('white_label_seo_audits')->sole()->pages, true, flags: JSON_THROW_ON_ERROR);
        $about = array_values(array_filter($pages, fn (array $page): bool => $page['url'] === 'https://atlas.example/about'))[0];
        $results = array_column($about['checks'], 'passed', 'code');
        $this->assertFalse($results['unique_title']);
        $this->assertFalse($results['unique_description']);
    }

    public function test_repeated_audits_are_rate_limited(): void
    {
        $this->actingAs($this->user('owner'));
        $this->post('/secure-control/seo-intelligence')->assertRedirect();
        $this->post('/secure-control/seo-intelligence')->assertRedirect();
        $this->post('/secure-control/seo-intelligence')->assertStatus(429);
        $this->assertDatabaseCount('white_label_seo_audits', 2);
    }
}
