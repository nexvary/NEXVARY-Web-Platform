<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\WhiteLabel\DependencyAdvisories;
use App\Services\WhiteLabel\GoogleSearchConsole;
use App\Services\WhiteLabel\IntegrationVault;
use App\Services\WhiteLabel\ProviderUnavailable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class WhiteLabelAdvisoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['white-label.enabled' => true, 'white-label.origin' => 'https://atlas.example']);
    }

    public function test_osv_queries_exact_production_packages_and_records_advisory_without_inventing_severity(): void
    {
        Http::fake(['https://api.osv.dev/v1/querybatch' => function ($request) {
            $queries = $request['queries'];
            foreach ($queries as $query) {
                $this->assertSame('Packagist', $query['package']['ecosystem']);
                $this->assertNotEmpty($query['version']);
                $this->assertArrayNotHasKey('token', $query);
            }
            $results = array_fill(0, count($queries), []);
            $results[0] = ['vulns' => [['id' => 'GHSA-fixture-advisory']], 'next_page_token' => 'more'];

            return Http::response(['results' => $results]);
        }]);
        $data = app(DependencyAdvisories::class)->run();
        $this->assertTrue($data['incomplete']);
        $this->assertSame('not_rated', $data['findings'][0]['severity']);
        $this->assertDatabaseHas('white_label_alerts', ['kind' => 'dependency_advisory', 'severity' => 'warning']);
        $this->assertDatabaseCount('white_label_provider_snapshots', 1);
    }

    public function test_provider_failure_never_records_a_clean_advisory_snapshot(): void
    {
        Http::fake(['https://api.osv.dev/v1/querybatch' => Http::response(['error' => 'unavailable'], 503)]);
        try {
            app(DependencyAdvisories::class)->run();
            $this->fail('Expected unavailable provider.');
        } catch (ProviderUnavailable) {
            $this->assertDatabaseCount('white_label_provider_snapshots', 0);
        }
    }

    public function test_google_inspection_reads_indexed_version_for_matching_property_only(): void
    {
        app(IntegrationVault::class)->save('search_console', ['access_token' => 'secret-access', 'expires_at' => now()->addHour()->timestamp]);
        Http::fake([
            'https://www.googleapis.com/webmasters/v3/sites' => Http::response(['siteEntry' => [['siteUrl' => 'https://atlas.example/', 'permissionLevel' => 'siteOwner']]]),
            'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect' => Http::response(['inspectionResult' => ['indexStatusResult' => ['verdict' => 'PASS', 'coverageState' => 'Submitted and indexed', 'sensitive_unused_field' => 'discard-me']]]),
        ]);
        $result = app(GoogleSearchConsole::class)->inspect('https://atlas.example/');
        $this->assertSame('google_indexed_version', $result['source']);
        $this->assertSame('PASS', $result['status']['verdict']);
        $this->assertArrayNotHasKey('sensitive_unused_field', $result['status']);
        $this->assertStringNotContainsString('secret-access', DB::table('white_label_provider_snapshots')->sole()->data);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect' && $request['inspectionUrl'] === 'https://atlas.example/');
    }
}
