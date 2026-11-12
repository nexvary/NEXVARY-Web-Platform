<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\WhiteLabel\Contracts\DnsResolver;
use App\Services\WhiteLabel\ProviderUnavailable;
use App\Services\WhiteLabel\SafeSiteClient;
use App\Services\WhiteLabel\SiteOwnership;
use App\Services\WhiteLabel\SiteScanQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class WhiteLabelSiteScanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['white-label.enabled' => true, 'white-label.origin' => 'https://atlas.example']);
        Http::preventStrayRequests();
        $this->dns(['8.8.8.8']);
    }

    private function dns(array $addresses): void
    {
        $this->app->instance(DnsResolver::class, new class($addresses) implements DnsResolver
        {
            public function __construct(private array $values) {}

            public function addresses(string $host): array
            {
                return $this->values;
            }
        });
    }

    private function verified(): void
    {
        DB::table('site_settings')->insert(['key' => 'white_label.verified_origin', 'value' => json_encode(['origin' => 'https://atlas.example', 'expires_at' => now()->addDays(30)->timestamp]), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_private_reserved_mapped_and_translation_addresses_are_rejected(): void
    {
        $client = app(SafeSiteClient::class);
        foreach (['127.0.0.1', '10.0.0.1', '169.254.169.254', '100.64.0.1', '192.0.2.1', '::1', '::ffff:169.254.169.254', '64:ff9b::a9fe:a9fe', 'fc00::1', 'fe80::1', '2002:7f00:1::', '2001:db8::1'] as $address) {
            $this->assertFalse($client->publicAddress($address), $address);
        }
        $this->assertTrue($client->publicAddress('8.8.8.8'));
        $this->assertTrue($client->publicAddress('2606:4700:4700::1111'));
        Http::assertNothingSent();
    }

    public function test_scope_userinfo_ports_and_arbitrary_queries_are_rejected_before_transport(): void
    {
        foreach (['http://atlas.example/', 'https://other.example/', 'https://atlas.example:8443/', 'https://user:pass@atlas.example/', 'https://atlas.example/secure-control/', 'https://atlas.example/?token=secret'] as $url) {
            try {
                app(SafeSiteClient::class)->get($url, 'https://atlas.example', ['/']);
                $this->fail('Unsafe target accepted: '.$url);
            } catch (ProviderUnavailable) {
                $this->assertTrue(true);
            }
        }
        Http::assertNothingSent();
    }

    public function test_mixed_dns_answers_fail_closed_without_network_request(): void
    {
        $this->dns(['8.8.8.8', '127.0.0.1']);
        try {
            app(SafeSiteClient::class)->get('https://atlas.example/', 'https://atlas.example', ['/']);
            $this->fail('Mixed public/private DNS must fail.');
        } catch (ProviderUnavailable) {
            Http::assertNothingSent();
        }
    }

    public function test_transport_pins_validated_address_disables_proxy_and_redirects_and_bounds_body(): void
    {
        Http::fake(['https://atlas.example/' => function ($request, array $options) {
            $this->assertFalse($options['allow_redirects']);
            $this->assertTrue($options['verify']);
            $this->assertSame('', $options['proxy']);
            $this->assertContains('atlas.example:443:8.8.8.8', $options['curl'][CURLOPT_RESOLVE]);

            return Http::response(str_repeat('x', 2048), 200, ['Content-Type' => 'text/plain']);
        }]);
        try {
            app(SafeSiteClient::class)->get('https://atlas.example/', 'https://atlas.example', ['/'], 1024);
            $this->fail('Oversize response must be rejected.');
        } catch (ProviderUnavailable) {
            Http::assertSentCount(1);
        }
    }

    public function test_ownership_challenge_must_match_and_expires_or_resets_on_origin_change(): void
    {
        Http::fake(['https://atlas.example/.well-known/platform-verification.txt' => function () {
            return Http::response(DB::table('site_settings')->where('key', 'white_label.ownership_token')->value('value'));
        }]);
        $ownership = app(SiteOwnership::class);
        $this->assertFalse($ownership->verified());
        $ownership->verify();
        $this->assertTrue($ownership->verified());
        $this->get(SiteOwnership::PATH)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        config(['white-label.origin' => 'https://other.example']);
        $this->assertFalse($ownership->verified());
        config(['white-label.origin' => 'https://atlas.example']);
        $this->travel(31)->days();
        $this->assertFalse($ownership->verified());
    }

    public function test_queue_requires_ownership_and_does_not_fetch_until_tick(): void
    {
        try {
            app(SiteScanQueue::class)->enqueue(false);
            $this->fail('Ownership required.');
        } catch (ProviderUnavailable) {
            $this->assertDatabaseCount('white_label_site_scans', 0);
        }
        $this->verified();
        app(SiteScanQueue::class)->enqueue(false);
        Http::assertNothingSent();
        $scan = DB::table('white_label_site_scans')->sole();
        $this->assertSame('queued', $scan->status);
        $this->assertStringNotContainsString('.env', $scan->paths);
        Http::fake(['https://atlas.example/robots.txt' => Http::response('User-agent: *', 200, ['Content-Type' => 'text/plain'])]);
        app(SiteScanQueue::class)->tick();
        $this->assertDatabaseHas('white_label_site_scans', ['cursor' => 1, 'status' => 'queued']);
    }

    public function test_redirect_cannot_escape_to_metadata_and_failure_raises_real_alert(): void
    {
        $this->verified();
        app(SiteScanQueue::class)->enqueue(false);
        Http::fake(['https://atlas.example/robots.txt' => Http::response('', 302, ['Location' => 'https://169.254.169.254/'])]);
        app(SiteScanQueue::class)->tick();
        $this->assertDatabaseHas('white_label_site_scans', ['status' => 'failed', 'error_code' => 'scope_network_or_response_rejected']);
        $this->assertDatabaseHas('white_label_alerts', ['kind' => 'security_scan_failure']);
        Http::assertSentCount(1);
    }

    public function test_explicit_probe_finding_never_persists_secret_body(): void
    {
        $this->verified();
        app(SiteScanQueue::class)->enqueue(true);
        DB::table('white_label_site_scans')->update(['paths' => json_encode(['/.env'])]);
        Http::fake(['https://atlas.example/.env' => Http::response("APP_KEY=secret-env-key\nDB_PASSWORD=secret-db-value", 200, ['Content-Type' => 'text/plain'])]);
        app(SiteScanQueue::class)->tick();
        $scan = DB::table('white_label_site_scans')->sole();
        $this->assertSame('completed', $scan->status);
        $this->assertStringNotContainsString('secret-env-key', $scan->results);
        $this->assertStringNotContainsString('secret-db-value', $scan->results);
        $this->assertFalse(json_decode($scan->results, true)[0]['checks'][0]['passed']);
        $this->assertDatabaseHas('white_label_alerts', ['kind' => 'sensitive_file_exposure', 'severity' => 'high']);
    }
}
