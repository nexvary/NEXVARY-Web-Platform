<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\WhiteLabel\IntegrationVault;
use App\Services\WhiteLabel\MonitoringSettings;
use App\Services\WhiteLabel\ScheduledOperations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class WhiteLabelSchedulingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['white-label.enabled' => true, 'white-label.origin' => 'https://atlas.example']);
        Http::preventStrayRequests();
    }

    private function verified(): void
    {
        DB::table('site_settings')->insert(['key' => 'white_label.verified_origin', 'value' => json_encode(['origin' => 'https://atlas.example', 'expires_at' => now()->addDays(30)->timestamp]), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_defaults_do_not_queue_or_contact_providers(): void
    {
        $operations = app(ScheduledOperations::class);
        $this->assertSame(0, $operations->enqueueDaily());
        $operations->tick();
        Http::assertNothingSent();
        $this->assertDatabaseCount('white_label_scheduled_runs', 0);
    }

    public function test_daily_network_authorization_deduplicates_and_never_enables_sensitive_probes(): void
    {
        $this->verified();
        app(MonitoringSettings::class)->save(['scheduled_network' => true]);
        $operations = app(ScheduledOperations::class);
        $this->assertSame(1, $operations->enqueueDaily());
        $this->assertSame(0, $operations->enqueueDaily());
        $operations->tick();
        $this->assertDatabaseHas('white_label_scheduled_runs', ['status' => 'completed', 'result_code' => 'assessment_queued']);
        $scan = DB::table('white_label_site_scans')->sole();
        $this->assertSame(0, (int) $scan->probes_authorized);
        $this->assertStringNotContainsString('.env', $scan->paths);
        Http::assertNothingSent();
    }

    public function test_revoked_consent_or_changed_origin_cancels_pending_work_before_network(): void
    {
        app(MonitoringSettings::class)->save(['scheduled_dependencies' => true]);
        $operations = app(ScheduledOperations::class);
        $operations->enqueueDaily();
        app(MonitoringSettings::class)->save(['scheduled_dependencies' => false]);
        $operations->tick();
        $this->assertDatabaseHas('white_label_scheduled_runs', ['status' => 'cancelled']);
        $this->travel(1)->days();
        app(MonitoringSettings::class)->save(['scheduled_dependencies' => true]);
        $operations->enqueueDaily();
        config(['white-label.origin' => 'https://other.example']);
        $operations->tick();
        $this->assertSame(2, DB::table('white_label_scheduled_runs')->where('status', 'cancelled')->count());
        Http::assertNothingSent();
    }

    public function test_provider_jobs_require_a_connection_and_fail_without_inventing_snapshots(): void
    {
        app(MonitoringSettings::class)->save(['scheduled_providers' => true]);
        $operations = app(ScheduledOperations::class);
        $this->assertSame(0, $operations->enqueueDaily());
        app(IntegrationVault::class)->save('cloudflare', ['zone' => str_repeat('a', 32), 'token' => 'encrypted-test-token']);
        $this->assertSame(1, $operations->enqueueDaily());
        Http::fake(['https://api.cloudflare.com/*' => Http::response([], 403)]);
        $operations->tick();
        $this->assertDatabaseHas('white_label_scheduled_runs', ['task' => 'cloudflare', 'status' => 'failed']);
        $this->assertDatabaseHas('white_label_alerts', ['kind' => 'scheduled_check_failure']);
        $this->assertDatabaseCount('white_label_provider_snapshots', 0);
    }

    public function test_dependency_schedule_sends_only_after_consent_and_stores_actual_result(): void
    {
        app(MonitoringSettings::class)->save(['scheduled_dependencies' => true]);
        Http::fake(['https://api.osv.dev/v1/querybatch' => fn ($request) => Http::response(['results' => array_fill(0, count($request['queries']), [])])]);
        $operations = app(ScheduledOperations::class);
        $operations->enqueueDaily();
        $operations->tick();
        $this->assertDatabaseHas('white_label_scheduled_runs', ['status' => 'completed', 'result_code' => 'snapshot_saved']);
        $this->assertDatabaseHas('white_label_provider_snapshots', ['provider' => 'dependencies_osv']);
        $operations->tick();
        Http::assertSentCount(1);
    }

    public function test_stale_workers_are_failed_not_replayed_and_corporate_mode_does_no_work(): void
    {
        app(MonitoringSettings::class)->save(['scheduled_dependencies' => true]);
        app(ScheduledOperations::class)->enqueueDaily();
        DB::table('white_label_scheduled_runs')->update(['status' => 'running', 'updated_at' => now()->subHour()]);
        app(ScheduledOperations::class)->tick();
        $this->assertDatabaseHas('white_label_scheduled_runs', ['status' => 'failed', 'result_code' => 'worker_interrupted']);
        config(['white-label.enabled' => false, 'nexvary.site_tools' => false]);
        $this->assertSame(0, app(ScheduledOperations::class)->enqueueDaily());
        Http::assertNothingSent();
    }
}
