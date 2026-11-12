<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\WhiteLabel\MonitoringSettings;
use App\Services\WhiteLabel\SecurityAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class WhiteLabelDeliveryRetryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['white-label.enabled' => true, 'mail.default' => 'smtp']);
        app(MonitoringSettings::class)->save(['alert_email' => 'alerts@atlas.example']);
        app(SecurityAlerts::class)->raise('login_failure', 'warning', 'test-actor');
    }

    public function test_failed_transport_retries_with_backoff_retains_history_and_stops_after_three(): void
    {
        Mail::shouldReceive('mailer')->with('smtp')->times(3)->andThrow(new \RuntimeException('private-smtp-secret-must-not-be-stored'));
        $alerts = app(SecurityAlerts::class);
        $this->assertSame(0, $alerts->deliver());
        $delivery = DB::table('white_label_alert_deliveries')->sole();
        $this->assertSame(1, (int) $delivery->attempts);
        $this->assertNotNull($delivery->next_attempt_at);
        $this->assertSame(0, $alerts->deliver());
        $this->travel(2)->minutes();
        $alerts->deliver();
        $this->travel(10)->minutes();
        $alerts->deliver();
        $this->assertSame(0, $alerts->deliver());
        $delivery = DB::table('white_label_alert_deliveries')->sole();
        $this->assertSame(3, (int) $delivery->attempts);
        $this->assertNull($delivery->next_attempt_at);
        $this->assertDatabaseCount('white_label_delivery_attempts', 3);
        $this->assertStringNotContainsString('private-smtp-secret', DB::table('white_label_delivery_attempts')->get()->toJson());
    }

    public function test_success_is_not_resent_and_records_transport_acceptance(): void
    {
        Mail::fake();
        $alerts = app(SecurityAlerts::class);
        $this->assertSame(1, $alerts->deliver());
        $this->assertSame(0, $alerts->deliver());
        $this->assertDatabaseHas('white_label_delivery_attempts', ['attempt' => 1, 'status' => 'sent']);
        $this->assertFalse($alerts->retry(DB::table('white_label_alert_deliveries')->sole()->id));
    }

    public function test_interrupted_or_legacy_pending_delivery_requires_explicit_retry(): void
    {
        Mail::fake();
        $id = DB::table('white_label_alert_deliveries')->insertGetId(['alert_id' => DB::table('white_label_alerts')->sole()->id, 'status' => 'pending', 'created_at' => now()->subHour()]);
        $alerts = app(SecurityAlerts::class);
        $this->assertSame(0, $alerts->deliver());
        $this->assertDatabaseHas('white_label_alert_deliveries', ['id' => $id, 'status' => 'uncertain']);
        Mail::assertNothingOutgoing();
        $this->assertFalse($alerts->retry($id));
        $this->travel(2)->minutes();
        $this->assertTrue($alerts->retry($id));
        $this->assertSame(1, $alerts->deliver());
    }

    public function test_owner_retry_requires_confirmation_and_only_queues_without_sending(): void
    {
        Mail::fake();
        $owner = User::query()->create(['name' => 'Owner', 'email' => 'owner@atlas.example', 'password' => 'disposable-password', 'is_admin' => true, 'role' => 'owner', 'email_verified_at' => now()]);
        $id = DB::table('white_label_alert_deliveries')->insertGetId(['alert_id' => DB::table('white_label_alerts')->sole()->id, 'status' => 'failed', 'attempts' => 3, 'created_at' => now()->subMinutes(10), 'finished_at' => now()->subMinutes(2)]);
        $this->actingAs($owner)->post('/secure-control/visitor-analytics/deliveries/'.$id.'/retry')->assertSessionHasErrors('retry_confirmation');
        $this->post('/secure-control/visitor-analytics/deliveries/'.$id.'/retry', ['retry_confirmation' => '1'])->assertRedirect();
        $this->assertDatabaseHas('white_label_alert_deliveries', ['id' => $id, 'status' => 'queued', 'attempts' => 3, 'max_attempts' => 4]);
        $this->assertDatabaseHas('security_audit_events', ['event' => 'security_alert.retry_queued']);
        Mail::assertNothingOutgoing();
    }

    public function test_acknowledgment_cancels_retry_and_logging_mailer_is_never_marked_sent(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();
        $alerts = app(SecurityAlerts::class);
        $this->assertSame(0, $alerts->deliver());
        $this->assertDatabaseHas('white_label_alert_deliveries', ['status' => 'failed', 'error_code' => 'smtp_not_configured']);
        Mail::assertNothingOutgoing();
        DB::table('white_label_alerts')->update(['acknowledged_at' => now()]);
        $this->travel(2)->minutes();
        $this->assertFalse($alerts->retry(DB::table('white_label_alert_deliveries')->sole()->id));
    }
}
