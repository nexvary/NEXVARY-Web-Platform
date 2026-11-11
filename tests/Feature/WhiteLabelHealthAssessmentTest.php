<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\WhiteLabel\IntegrationVault;
use App\Services\WhiteLabel\MonitoringSettings;
use App\Services\WhiteLabel\SecurityHealthAssessment;
use App\Support\Brand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class WhiteLabelHealthAssessmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['white-label.enabled' => true, 'white-label.origin' => 'https://atlas.example']);
    }

    public function test_unknown_controls_are_not_passed_and_stale_or_changed_dependency_evidence_is_excluded(): void
    {
        app(MonitoringSettings::class)->save(['detection' => true]);
        $service = app(SecurityHealthAssessment::class);
        $result = $service->evaluate(['debug_disabled' => true], ['status' => 'unconfigured']);
        $this->assertSame(2, $result['measured']);
        $this->assertNull($result['checks']['source_integrity']);
        $this->assertNull($result['checks']['external_backup_verified']);
        app(IntegrationVault::class)->snapshot('dependencies_osv', ['lock_fingerprint' => hash_file('sha256', base_path('composer.lock')), 'incomplete' => false, 'findings' => []]);
        $this->assertTrue($service->evaluate([], ['status' => 'unconfigured'])['checks']['dependency_advisory_check']);
        $this->travel(25)->hours();
        $this->assertNull($service->evaluate([], ['status' => 'unconfigured'])['checks']['dependency_advisory_check']);
        app(IntegrationVault::class)->snapshot('dependencies_osv', ['lock_fingerprint' => str_repeat('0', 64), 'incomplete' => false, 'findings' => []]);
        $this->assertNull($service->evaluate([], ['status' => 'unconfigured'])['checks']['dependency_advisory_check']);
    }

    public function test_rejected_brand_upload_is_logged_without_filename_or_contents(): void
    {
        app(MonitoringSettings::class)->save(['detection' => true]);
        Storage::fake('local');
        $owner = User::query()->create(['name' => 'Owner', 'email' => 'owner@atlas.example', 'password' => 'disposable-password', 'is_admin' => true, 'role' => 'owner', 'email_verified_at' => now()]);
        $identity = collect(Brand::profile())->except(['enabled', 'logo', 'hero'])->all();
        $this->actingAs($owner)->post('/secure-control/branding', [...$identity, 'index_public_pages' => false, 'logo_file' => UploadedFile::fake()->create('private-avatar.svg', 2, 'image/svg+xml')])->assertSessionHasErrors('logo_file');
        $event = DB::table('white_label_security_events')->sole();
        $this->assertSame('upload_rejected', $event->kind);
        $this->assertStringNotContainsString('private-avatar', json_encode($event));
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_repeated_unknown_endpoints_are_recorded_without_retaining_paths_or_query_secrets(): void
    {
        app(MonitoringSettings::class)->save(['analytics' => true, 'detection' => true]);
        for ($i = 0; $i < 10; $i++) {
            $this->get('/unknown-sensitive-value-'.$i.'?token=secret-query')->assertNotFound();
        }
        $this->assertDatabaseCount('white_label_security_events', 10);
        $this->assertDatabaseHas('white_label_alerts', ['kind' => 'endpoint_not_found']);
        $row = DB::table('white_label_request_metrics')->first();
        $this->assertSame('[other]', $row->surface);
        $this->assertStringNotContainsString('sensitive-value', DB::table('white_label_security_events')->get()->toJson());
        $this->assertStringNotContainsString('secret-query', json_encode($row));
    }
}
