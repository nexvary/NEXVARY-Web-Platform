<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\WhiteLabel\AccessPolicy;
use App\Services\WhiteLabel\MonitoringSettings;
use App\Services\WhiteLabel\SecurityAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

final class WhiteLabelMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['mail.default' => 'smtp', 'white-label.enabled' => true, 'white-label.name' => 'Atlas Systems', 'white-label.origin' => 'https://atlas.example']);
    }

    private function owner(): User
    {
        return User::query()->create(['name' => 'Owner', 'email' => 'owner@atlas.example', 'password' => 'example-password-1234', 'is_admin' => true, 'role' => 'owner', 'email_verified_at' => now()]);
    }

    public function test_country_header_requires_verified_proxy_and_ip_allow_precedes_country_blocks(): void
    {
        $policies = app(AccessPolicy::class);
        $request = Request::create('/about', server: ['REMOTE_ADDR' => '203.0.113.5', 'HTTP_CF_IPCOUNTRY' => 'EG']);
        $this->assertNull($policies->country($request));
        config(['white-label.trusted_country_proxies' => ['203.0.113.0/24']]);
        $this->assertSame('EG', $policies->country($request));
        $policies->create('country', 'block', 'EG', 'Temporary review', 1);
        $this->assertSame('block', $policies->decision($request, 'EG'));
        $policies->create('ip', 'allow', '203.0.113.5', 'Trusted office', 1);
        $this->assertSame('allow', $policies->decision($request, 'EG'));
        $this->assertStringNotContainsString('203.0.113.5', DB::table('white_label_access_policies')->where('kind', 'ip')->value('target_encrypted'));
        $this->travel(2)->hours();
        $this->assertSame('allow', $policies->decision($request, 'EG'));
    }

    public function test_country_allowlist_fails_closed_for_unknown_but_admin_and_login_remain_reachable(): void
    {
        app(AccessPolicy::class)->create('country', 'allow', 'EG', 'Country allowlist', 1);
        $this->get('/about')->assertForbidden();
        $this->get('/secure-access/login')->assertOk();
        $this->actingAs($this->owner())->get('/secure-control/visitor-analytics?lang=ar')->assertOk()->assertSee('dir="rtl"', false);
        $this->get('/about')->assertOk();
    }

    public function test_ip_block_revocation_and_emergency_recovery_are_effective(): void
    {
        $id = app(AccessPolicy::class)->create('ip', 'block', '127.0.0.1', 'Test policy', 1);
        $this->get('/')->assertForbidden();
        $this->actingAs($this->owner())->post('/secure-control/visitor-analytics/policies/'.$id.'/revoke')->assertRedirect();
        $this->assertNotNull(DB::table('white_label_access_policies')->where('id', $id)->value('revoked_at'));
        app(AccessPolicy::class)->create('country', 'allow', 'EG', 'Test recovery', 1);
        $this->artisan('white-label:access-recover')->assertExitCode(0);
        $this->assertSame(0, DB::table('white_label_access_policies')->whereNull('revoked_at')->count());
    }

    public function test_analytics_are_opt_in_respect_dnt_and_never_persist_query_tokens_or_raw_ip(): void
    {
        $this->get('/about?access_token=secret-value')->assertOk();
        $this->assertDatabaseCount('white_label_request_metrics', 0);
        app(MonitoringSettings::class)->save(['analytics' => true]);
        $this->withHeaders(['Referer' => 'https://search.example/find?token=secret-value', 'User-Agent' => 'Mobile test-bot'])->get('/about?access_token=secret-value')->assertOk();
        $row = DB::table('white_label_request_metrics')->sole();
        $this->assertSame('/about', $row->surface);
        $this->assertSame('search.example', $row->referrer_host);
        $this->assertSame('mobile', $row->device);
        $this->assertSame(1, (int) $row->bot);
        $this->assertStringNotContainsString('secret-value', json_encode($row));
        $this->assertStringNotContainsString('127.0.0.1', json_encode($row));
        $this->withHeader('DNT', '1')->get('/about')->assertOk();
        $this->assertDatabaseCount('white_label_request_metrics', 1);
    }

    public function test_detection_limits_public_traffic_and_deduplicates_alerts(): void
    {
        app(MonitoringSettings::class)->save(['detection' => true, 'request_limit' => 30]);
        $key = 'white-label-traffic:'.app(AccessPolicy::class)->hash('127.0.0.1');
        for ($i = 0; $i < 30; $i++) {
            RateLimiter::hit($key, 60);
        }
        for ($i = 0; $i < 7; $i++) {
            $this->get('/about')->assertStatus(429)->assertHeader('Retry-After');
        }
        $this->assertDatabaseCount('white_label_security_events', 7);
        $this->assertDatabaseCount('white_label_alerts', 1);
        $this->travel(61)->seconds();
        $this->get('/about')->assertOk();
    }

    public function test_only_owner_can_change_monitoring_or_create_policy_and_invalid_rules_are_rejected(): void
    {
        $this->post('/secure-control/visitor-analytics/policies', [])->assertRedirect();
        $this->actingAs($this->owner())->post('/secure-control/visitor-analytics/policies', ['kind' => 'ip', 'action' => 'block', 'target' => 'invalid', 'hours' => 1, 'reason' => 'test'])->assertSessionHasErrors('target');
        $this->post('/secure-control/visitor-analytics/policies', ['kind' => 'ip', 'action' => 'block', 'target' => '127.0.0.1', 'hours' => 9999, 'reason' => 'test'])->assertSessionHasErrors('hours');
        $this->assertDatabaseCount('white_label_access_policies', 0);
        config(['white-label.enabled' => false, 'nexvary.site_tools' => false]);
        $this->post('/secure-control/visitor-analytics/settings', [])->assertForbidden();
    }

    public function test_mail_delivery_is_bounded_recorded_once_and_acknowledgment_stops_delivery(): void
    {
        Mail::fake();
        app(MonitoringSettings::class)->save(['alert_email' => 'alerts@atlas.example']);
        $alerts = app(SecurityAlerts::class);
        $alerts->raise('login_failure', 'warning', 'hashed-actor');
        $alerts->raise('login_failure', 'warning', 'hashed-actor');
        $this->assertSame(1, $alerts->deliver());
        $this->assertSame(0, $alerts->deliver());
        $this->assertDatabaseHas('white_label_alert_deliveries', ['status' => 'sent']);
        $alerts->raise('file_integrity_change', 'high', 'installation');
        $id = DB::table('white_label_alerts')->latest('id')->value('id');
        $this->actingAs($this->owner())->post('/secure-control/visitor-analytics/alerts/'.$id.'/acknowledge')->assertRedirect();
        $this->assertSame(0, $alerts->deliver());
    }

    public function test_scheduled_history_is_paginated_without_hiding_older_records(): void
    {
        for ($index = 0; $index < 31; $index++) {
            DB::table('white_label_scheduled_runs')->insert(['task' => 'dependencies', 'origin' => 'https://atlas.example', 'scheduled_day' => now()->toDateString(), 'deduplication_key' => hash('sha256', 'fixture-'.$index), 'status' => 'completed', 'result_code' => 'snapshot_saved', 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->actingAs($this->owner())->get('/secure-control/visitor-analytics?lang=ar&schedule_page=2')->assertOk()
            ->assertViewHas('scheduledRuns', fn ($paginator): bool => $paginator->currentPage() === 2 && $paginator->count() === 15 && $paginator->total() === 31)
            ->assertSee('الصفحة 2 / 3')->assertSee('صفحات الفحوص المجدولة');
    }

    public function test_retention_removes_old_monitoring_data_but_keeps_current_data(): void
    {
        app(SecurityAlerts::class)->raise('login_failure', 'warning', 'actor');
        $this->travel(91)->days();
        app(SecurityAlerts::class)->raise('login_failure', 'warning', 'actor');
        $this->artisan('white-label:maintenance')->assertExitCode(0);
        $this->assertDatabaseCount('white_label_alerts', 1);
    }
}
