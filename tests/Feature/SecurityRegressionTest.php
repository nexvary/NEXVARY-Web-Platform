<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Deployment\DeploymentPublisher;
use App\Services\Deployment\ProjectHealthCheck;
use App\Services\WhiteLabel\Contracts\DnsResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

final class SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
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

    private function user(string $role = 'owner'): User
    {
        $user = User::query()->create([
            'name' => 'Audit User', 'email' => $role.'@example.test',
            'password' => 'test-password-with-twelve-characters',
            'email_verified_at' => now(), 'is_admin' => true, 'role' => $role,
        ]);
        if ($role === 'assistant') {
            $user->forceFill(['app_center_role' => 'assistant'])->save();
        }

        return $user;
    }

    private function project(array $overrides = []): int
    {
        return DB::table('portfolio_apps')->insertGetId(array_replace([
            'slug' => 'audit-project', 'name' => 'Confidential Audit Project',
            'summary' => 'A project used to verify publication security boundaries.',
            'platform' => 'Windows', 'is_published' => true, 'review_status' => 'approved',
            'visibility' => 'public', 'distribution_mode' => 'download', 'download_enabled' => true,
            'apk_url' => 'https://downloads.nexvary.com/audit.exe',
            'created_at' => now(), 'updated_at' => now(),
        ], $overrides));
    }

    private function manifest(string $health = 'https://demo.nexvary.com/health'): array
    {
        return [
            'name' => 'Audit Demo', 'slug' => 'audit-demo',
            'description' => 'A project used to verify health check security boundaries.',
            'category' => 'Security', 'status' => 'Beta', 'visibility' => 'public',
            'website' => 'https://demo.nexvary.com', 'technologies' => ['PHP'],
            'healthCheck' => $health, 'deploymentMode' => 'deploy_publish', 'publishToWebsite' => true,
        ];
    }

    public function test_private_project_is_absent_from_all_public_surfaces_even_if_published(): void
    {
        $id = $this->project(['visibility' => 'private']);
        DB::table('app_releases')->insert([
            'portfolio_app_id' => $id, 'version' => '1.0.0', 'channel' => 'stable',
            'status' => 'published', 'download_url' => 'https://downloads.nexvary.com/private.exe',
            'sha256' => str_repeat('a', 64), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->get('/our-work')->assertOk()->assertDontSee('Confidential Audit Project');
        $this->get('/our-work/audit-project')->assertNotFound();
        $this->get('/our-work/audit-project/download')->assertNotFound();
        $this->get('/apps/audit-project/update.json')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/our-work/audit-project');
    }

    public function test_disabled_distribution_does_not_expose_update_download(): void
    {
        $id = $this->project(['distribution_mode' => 'private', 'download_enabled' => false]);
        DB::table('app_releases')->insert([
            'portfolio_app_id' => $id, 'version' => '1.0.0', 'channel' => 'stable',
            'status' => 'published', 'download_url' => 'https://downloads.nexvary.com/private.exe',
            'sha256' => str_repeat('a', 64), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->get('/apps/audit-project/update.json')->assertNotFound();
    }

    public function test_assistant_cannot_unpublish_another_users_project_by_submitting_it(): void
    {
        $owner = $this->user();
        $id = $this->project(['created_by' => $owner->id]);
        $assistant = $this->user('assistant');
        $this->actingAs($assistant)->post('/app-center/apps/'.$id.'/submit')->assertForbidden();
        $this->assertDatabaseHas('portfolio_apps', ['id' => $id, 'is_published' => true, 'review_status' => 'approved']);
    }

    public function test_assistant_can_submit_own_draft_but_cannot_resubmit_approved_project(): void
    {
        $assistant = $this->user('assistant');
        $id = $this->project(['created_by' => $assistant->id, 'is_published' => false, 'review_status' => 'draft']);
        $this->actingAs($assistant)->post('/app-center/apps/'.$id.'/submit')->assertRedirect();
        $this->assertDatabaseHas('portfolio_apps', ['id' => $id, 'review_status' => 'pending']);
        DB::table('portfolio_apps')->where('id', $id)->update(['review_status' => 'approved', 'is_published' => true]);
        $this->post('/app-center/apps/'.$id.'/submit')->assertStatus(422);
    }

    public function test_app_center_responses_are_not_cacheable_or_indexable(): void
    {
        $this->actingAs($this->user())->get('/app-center')
            ->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    }

    public function test_secret_settings_never_reach_inertia_props(): void
    {
        DB::table('site_settings')->insert([
            'key' => 'audit.secret', 'value' => 'private-sentinel-value', 'is_secret' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($this->user())->get('/secure-control/settings')
            ->assertOk()->assertDontSee('private-sentinel-value');
    }

    public function test_private_project_cannot_be_published_via_deployment_controls(): void
    {
        $id = $this->project(['visibility' => 'private', 'is_published' => false]);
        $this->actingAs($this->user())->post('/secure-control/deployments/projects/'.$id.'/publication', ['published' => true])
            ->assertStatus(422);
        $this->assertDatabaseHas('portfolio_apps', ['id' => $id, 'is_published' => false]);
    }

    public function test_health_check_disables_redirects_and_rejects_redirect_response(): void
    {
        Http::fake(function ($request, $options) {
            $this->assertFalse($options['allow_redirects']);
            $this->assertSame(['demo.nexvary.com:443:8.8.8.8'], $options['curl'][CURLOPT_RESOLVE]);
            $this->assertSame('', $options['proxy']);

            return Http::response('', 302, ['Location' => 'http://127.0.0.1/internal']);
        });
        $this->expectException(RuntimeException::class);
        app(DeploymentPublisher::class)->publishAfterHealth($this->manifest(), []);
    }

    public function test_health_check_rejects_credentials_and_nonstandard_ports_before_network(): void
    {
        Http::fake();
        foreach (['https://user:secret@demo.nexvary.com/health', 'https://demo.nexvary.com:8443/health'] as $url) {
            try {
                app(DeploymentPublisher::class)->publishAfterHealth($this->manifest($url), []);
                $this->fail('Unsafe health URL was accepted.');
            } catch (RuntimeException $exception) {
                Http::assertNothingSent();
            }
        }
    }

    public function test_owner_can_unpublish_an_approved_project(): void
    {
        $id = $this->project();
        $this->actingAs($this->user())->post('/app-center/apps/'.$id.'/unpublish')->assertRedirect();
        $this->assertDatabaseHas('portfolio_apps', ['id' => $id, 'is_published' => false, 'review_status' => 'draft']);
    }

    public function test_private_project_cannot_be_published_via_app_center_approval(): void
    {
        $id = $this->project(['visibility' => 'internal', 'review_status' => 'pending', 'is_published' => false]);
        $this->actingAs($this->user())->post('/app-center/apps/'.$id.'/approve')->assertStatus(422);
        $this->assertDatabaseHas('portfolio_apps', ['id' => $id, 'is_published' => false]);
    }

    public function test_assistant_cannot_create_a_release_for_another_users_project(): void
    {
        $owner = $this->user();
        $id = $this->project(['created_by' => $owner->id]);
        $this->actingAs($this->user('assistant'))->post('/app-center/releases', [
            'portfolio_app_id' => $id, 'version' => '1.2.0', 'channel' => 'stable',
            'download_url' => 'https://downloads.nexvary.com/test.exe', 'sha256' => str_repeat('a', 64),
            'is_mandatory' => false,
        ])->assertForbidden();
        $this->assertDatabaseMissing('app_releases', ['portfolio_app_id' => $id, 'version' => '1.2.0']);
    }

    public function test_assistant_cannot_submit_another_users_release(): void
    {
        $owner = $this->user();
        $id = $this->project(['created_by' => $owner->id]);
        $release = DB::table('app_releases')->insertGetId([
            'portfolio_app_id' => $id, 'version' => '1.0.0', 'channel' => 'stable',
            'status' => 'draft', 'created_by' => $owner->id,
            'download_url' => 'https://downloads.nexvary.com/test.exe', 'sha256' => str_repeat('a', 64),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($this->user('assistant'))->post('/app-center/releases/'.$release.'/submit')->assertForbidden();
        $this->assertDatabaseHas('app_releases', ['id' => $release, 'status' => 'draft']);
    }

    public function test_public_download_and_update_remain_available_when_distribution_is_enabled(): void
    {
        $id = $this->project();
        DB::table('app_releases')->insert([
            'portfolio_app_id' => $id, 'version' => '1.0.0', 'channel' => 'stable',
            'status' => 'published', 'download_url' => 'https://downloads.nexvary.com/test.exe',
            'sha256' => str_repeat('a', 64), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->get('/apps/audit-project/update.json')->assertOk()->assertJsonPath('version', '1.0.0');
        $this->get('/our-work/audit-project/download')->assertRedirect('https://downloads.nexvary.com/audit.exe');
    }

    public function test_external_hosts_and_domain_suffix_confusion_are_rejected_before_network(): void
    {
        Http::fake();
        foreach (['https://nexvary.com.attacker.test/health', 'http://demo.nexvary.com/health', 'https://127.0.0.1/health'] as $url) {
            try {
                app(ProjectHealthCheck::class)->get($url);
                $this->fail('Unsafe health URL was accepted.');
            } catch (RuntimeException $exception) {
                Http::assertNothingSent();
            }
        }
    }

    public function test_audit_chain_verifies_after_a_real_admin_request_and_detects_tampering(): void
    {
        $this->travelTo(now()->setMicrosecond(123456));
        $this->actingAs($this->user())->get('/secure-control/settings')->assertOk();
        $this->artisan('security:audit-verify')->assertSuccessful();
        DB::table('security_audit_events')->update(['event' => 'tampered']);
        $this->artisan('security:audit-verify')->assertFailed();
    }

    public function test_health_check_refuses_private_and_mixed_dns_answers_before_network(): void
    {
        Http::fake();
        foreach ([['127.0.0.1'], ['169.254.169.254'], ['8.8.8.8', '10.0.0.1'], ['::ffff:127.0.0.1'], []] as $addresses) {
            $this->dns($addresses);
            try {
                app(ProjectHealthCheck::class)->get('https://demo.nexvary.com/health');
                $this->fail('Unsafe DNS response was accepted.');
            } catch (RuntimeException $exception) {
                Http::assertNothingSent();
            }
        }
    }
}
