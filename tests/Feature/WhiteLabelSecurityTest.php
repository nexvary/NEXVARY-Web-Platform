<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\WhiteLabel\FileIntegrity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class WhiteLabelSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['white-label.enabled' => true, 'white-label.name' => 'Atlas Systems']);
    }

    private function user(string $role): User
    {
        return User::query()->create(['name' => 'Owner', 'email' => $role.'@atlas.example', 'password' => 'example-password-1234', 'is_admin' => true, 'role' => $role, 'email_verified_at' => now()]);
    }

    public function test_only_independent_owner_can_view_configuration_and_events(): void
    {
        $this->get('/secure-control/security-center')->assertRedirect();
        $this->actingAs($this->user('editor'))->get('/secure-control/security-center')->assertForbidden();
        $this->actingAs($this->user('owner'))->get('/secure-control/security-center?lang=ar')
            ->assertOk()->assertSee('dir="rtl"', false)->assertSee('unconfigured')->assertDontSee(config('app.key'));
        config(['white-label.enabled' => false, 'nexvary.site_tools' => false]);
        $this->get('/secure-control/security-center')->assertForbidden();
    }

    public function test_baseline_requires_explicit_cli_acceptance_and_never_contains_environment_secrets(): void
    {
        $this->artisan('white-label:integrity-baseline', ['release' => 'test-1'])->assertExitCode(1);
        $this->assertDatabaseCount('white_label_integrity_baselines', 0);
        $this->artisan('white-label:integrity-baseline', ['release' => 'test-1', '--accept' => true])->assertExitCode(0);
        $baseline = DB::table('white_label_integrity_baselines')->sole();
        $hashes = json_decode($baseline->hashes, true, flags: JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('config/session.php', $hashes);
        foreach ($hashes as $path => $hash) {
            $this->assertMatchesRegularExpression('~^(app|routes|config)/.+\.php$~', $path);
            $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/D', $hash);
        }
        $this->assertStringNotContainsString(config('app.key'), $baseline->hashes);
        $this->artisan('white-label:integrity-check')->assertExitCode(0);
    }

    public function test_modified_added_and_removed_files_are_reported_without_accepting_changes(): void
    {
        $integrity = app(FileIntegrity::class);
        $this->assertSame('unconfigured', $integrity->compare()['status']);
        $this->artisan('white-label:integrity-check')->assertExitCode(1);
        $integrity->accept('trusted');
        $baseline = DB::table('white_label_integrity_baselines')->sole();
        $hashes = json_decode($baseline->hashes, true, flags: JSON_THROW_ON_ERROR);
        $hashes['config/session.php'] = str_repeat('0', 64);
        unset($hashes['config/white-label.php']);
        $hashes['app/Removed.php'] = str_repeat('0', 64);
        DB::table('white_label_integrity_baselines')->where('id', $baseline->id)->update(['hashes' => json_encode($hashes, JSON_THROW_ON_ERROR)]);
        $result = $integrity->compare();
        $this->assertSame('review', $result['status']);
        $this->assertContains(['path' => 'config/session.php', 'kind' => 'modified'], $result['changes']);
        $this->assertContains(['path' => 'config/white-label.php', 'kind' => 'added'], $result['changes']);
        $this->assertContains(['path' => 'app/Removed.php', 'kind' => 'removed'], $result['changes']);
        $this->artisan('white-label:integrity-check')->assertExitCode(1);
        $this->assertDatabaseCount('white_label_integrity_baselines', 1);
    }
}
