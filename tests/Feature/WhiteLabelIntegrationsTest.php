<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\WhiteLabel\CloudflareWaf;
use App\Services\WhiteLabel\GoogleSearchConsole;
use App\Services\WhiteLabel\IntegrationVault;
use App\Services\WhiteLabel\PageSpeedMetrics;
use App\Services\WhiteLabel\ProviderUnavailable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class WhiteLabelIntegrationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        config(['white-label.enabled' => true, 'white-label.name' => 'Atlas Systems', 'white-label.origin' => 'https://atlas.example']);
    }

    private function owner(): User
    {
        return User::query()->create(['name' => 'Owner', 'email' => 'owner@atlas.example', 'password' => 'example-password-1234', 'is_admin' => true, 'role' => 'owner', 'email_verified_at' => now()]);
    }

    private function tokens(): void
    {
        app(IntegrationVault::class)->save('search_console', ['access_token' => 'secret-access', 'refresh_token' => 'secret-refresh', 'expires_at' => now()->addHour()->timestamp]);
    }

    public function test_credentials_are_encrypted_never_rendered_and_page_does_not_fetch(): void
    {
        $this->actingAs($this->owner())->post('/secure-control/integrations', ['provider' => 'cloudflare', 'zone' => str_repeat('a', 32), 'token' => 'secret-cloudflare-token-value'])->assertSessionHasNoErrors();
        $cipher = DB::table('white_label_integrations')->sole()->credentials_encrypted;
        $this->assertStringNotContainsString('secret-cloudflare-token-value', $cipher);
        $this->get('/secure-control/integrations?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertDontSee('secret-cloudflare-token-value')->assertSee('OAuth');
        Http::assertNothingSent();
        $this->post('/secure-control/integrations/cloudflare/disconnect')->assertRedirect();
        $this->assertDatabaseCount('white_label_integrations', 0);
    }

    public function test_oauth_state_pkce_and_read_only_scope_and_one_time_callback(): void
    {
        config(['white-label.google_client_id' => 'client-id', 'white-label.google_client_secret' => 'client-secret', 'white-label.google_redirect_uri' => 'https://atlas.example/secure-control/integrations/google/callback']);
        $this->actingAs($this->owner());
        $response = $this->get('/secure-control/integrations/google/start')->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $params);
        $this->assertSame(GoogleSearchConsole::SCOPE, $params['scope']);
        $this->assertSame('S256', $params['code_challenge_method']);
        $flow = session('white_label.oauth');
        $this->assertNotSame($flow['verifier'], $params['code_challenge']);
        Http::fake(['https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'new-secret', 'refresh_token' => 'new-refresh', 'expires_in' => 3600, 'scope' => GoogleSearchConsole::SCOPE])]);
        $callback = '/secure-control/integrations/google/callback?state='.$params['state'].'&code=secret-code';
        $this->get($callback)->assertRedirect('/secure-control/integrations');
        $this->assertSame('new-secret', app(IntegrationVault::class)->read('search_console')['access_token']);
        $this->get($callback)->assertForbidden();
        Http::assertSentCount(1);
    }

    public function test_invalid_or_expired_oauth_state_never_contacts_google(): void
    {
        $this->actingAs($this->owner())->withSession(['white_label.oauth' => ['owner' => 1, 'state' => 'correct', 'verifier' => 'secret', 'expires_at' => now()->subMinute()->timestamp]])
            ->get('/secure-control/integrations/google/callback?state=wrong&code=secret-code')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_search_console_only_reads_verified_matching_properties_and_saves_actual_rows(): void
    {
        $this->tokens();
        Http::fake([
            'https://www.googleapis.com/webmasters/v3/sites' => Http::response(['siteEntry' => [
                ['siteUrl' => 'https://atlas.example/', 'permissionLevel' => 'siteOwner'],
                ['siteUrl' => 'https://other.example/', 'permissionLevel' => 'siteOwner'],
                ['siteUrl' => 'sc-domain:atlas.example', 'permissionLevel' => 'siteFullUser'],
                ['siteUrl' => 'sc-domain:example', 'permissionLevel' => 'siteUnverifiedUser'],
            ]]),
            'https://www.googleapis.com/webmasters/v3/sites/*/searchAnalytics/query' => Http::response(['rows' => [['keys' => ['real query'], 'clicks' => 5, 'impressions' => 100, 'ctr' => 0.05, 'position' => 8.4]]]),
        ]);
        $service = app(GoogleSearchConsole::class);
        $this->assertSame(['https://atlas.example/', 'sc-domain:atlas.example'], $service->properties());
        $data = $service->sync('https://atlas.example/');
        $this->assertSame(5.0, $data['summary'][0]['clicks']);
        $this->assertSame('real query', $data['queries'][0]['keys'][0]);
        $this->actingAs($this->owner())->get('/secure-control/integrations')->assertOk()->assertSee('real query')->assertSee('5.00%')->assertDontSee('secret-access');
        $this->assertDatabaseCount('white_label_provider_snapshots', 1);
        $this->expectException(ProviderUnavailable::class);
        $service->sync('https://other.example/');
    }

    public function test_refresh_token_is_rotated_in_encrypted_storage_and_api_failure_never_fakes_results(): void
    {
        $this->tokens();
        $tokens = app(IntegrationVault::class)->read('search_console');
        $tokens['expires_at'] = now()->subMinute()->timestamp;
        app(IntegrationVault::class)->save('search_console', $tokens);
        Http::fake(['https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'rotated-secret', 'expires_in' => 3600]), 'https://www.googleapis.com/webmasters/v3/sites' => Http::response([], 403)]);
        try {
            app(GoogleSearchConsole::class)->properties();
            $this->fail('Expected a provider error.');
        } catch (ProviderUnavailable $error) {
            $this->assertStringNotContainsString('rotated-secret', $error->getMessage());
        }
        $this->assertSame('rotated-secret', app(IntegrationVault::class)->read('search_console')['access_token']);
        $this->assertDatabaseCount('white_label_provider_snapshots', 0);
    }

    public function test_pagespeed_lab_and_crux_field_data_remain_distinct_with_missing_inp_null(): void
    {
        app(IntegrationVault::class)->save('pagespeed', ['key' => 'secret-key']);
        Http::fake([
            'https://www.googleapis.com/pagespeedonline/v5/runPagespeed*' => Http::response(['analysisUTCTimestamp' => '2026-11-11T00:00:00Z', 'lighthouseResult' => ['categories' => ['performance' => ['score' => 0.91]], 'audits' => ['largest-contentful-paint' => ['numericValue' => 1200], 'cumulative-layout-shift' => ['numericValue' => 0.03], 'total-blocking-time' => ['numericValue' => 50]]]]),
            'https://chromeuxreport.googleapis.com/v1/records:queryRecord*' => Http::response([], 404),
        ]);
        $data = app(PageSpeedMetrics::class)->measure();
        $this->assertSame(91.0, $data['lab']['score']);
        $this->assertSame(50, $data['lab']['tbt_ms']);
        $this->assertNull($data['field']);
        $this->assertSame('unavailable', $data['field_status']);
        $this->actingAs($this->owner())->get('/secure-control/integrations')->assertOk()->assertSee('91 / 100')->assertSee('Unavailable:')->assertDontSee('secret-key');
        $this->assertStringNotContainsString('secret-key', DB::table('white_label_provider_snapshots')->sole()->data);
    }

    public function test_cloudflare_rejects_wrong_zone_and_handles_plan_limit_without_writing_rules(): void
    {
        app(IntegrationVault::class)->save('cloudflare', ['zone' => str_repeat('a', 32), 'token' => 'cloud-secret']);
        Http::fake([
            'https://api.cloudflare.com/client/v4/zones/'.str_repeat('a', 32) => Http::sequence()->push(['success' => true, 'result' => ['name' => 'atlas.example', 'status' => 'active']])->push(['success' => true, 'result' => ['name' => 'other.example']]),
            'https://api.cloudflare.com/client/v4/zones/*/rulesets/*' => Http::response(['success' => false], 403),
        ]);
        $data = app(CloudflareWaf::class)->inspect();
        $this->assertFalse($data['custom_rules_visible']);
        $this->assertSame('read_only', $data['mode']);
        Http::assertNotSent(fn ($request): bool => $request->method() !== 'GET');
        $this->expectException(ProviderUnavailable::class);
        app(CloudflareWaf::class)->inspect();
    }

    public function test_invalid_secret_is_not_flashed_to_session(): void
    {
        $this->actingAs($this->owner())->post('/secure-control/integrations', ['provider' => 'cloudflare', 'zone' => 'invalid', 'token' => 'sensitive-token-value'])->assertSessionHasErrors('zone');
        $this->assertArrayNotHasKey('token', session('_old_input', []));
    }
}
