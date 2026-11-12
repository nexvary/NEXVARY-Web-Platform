<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\WhiteLabel\Contracts\LicenseProvider;
use App\Services\WhiteLabel\MonitoringSettings;
use App\Services\WhiteLabel\SystemHealth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class WhiteLabelInstallationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        File::ensureDirectoryExists(storage_path('framework/cache/data'));
        config(['white-label.enabled' => true, 'white-label.name' => 'Atlas Systems', 'white-label.origin' => 'https://atlas.example']);
    }

    public function test_installer_checks_compatibility_creates_owner_and_never_overwrites_existing_installation(): void
    {
        $this->assertSame([], array_keys(array_filter(app(SystemHealth::class)->checks(), fn (bool $passed): bool => ! $passed)));
        $this->artisan('white-label:preflight')->assertExitCode(0);
        $this->artisan('white-label:install', ['email' => 'owner@atlas.example'])
            ->expectsQuestion('New owner password (minimum 12 characters)', 'disposable-install-password')
            ->expectsQuestion('Confirm password', 'disposable-install-password')->assertExitCode(0);
        $owner = User::query()->sole();
        $this->assertTrue(Hash::check('disposable-install-password', $owner->password));
        $this->assertSame('owner', $owner->role);
        $this->assertDatabaseHas('site_settings', ['key' => 'white_label.version', 'value' => SystemHealth::VERSION]);
        $this->artisan('white-label:install', ['email' => 'other@atlas.example'])->assertExitCode(1);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_invalid_environment_or_password_never_creates_an_owner(): void
    {
        $this->artisan('white-label:install', ['email' => 'owner@atlas.example'])
            ->expectsQuestion('New owner password (minimum 12 characters)', 'long-disposable-password')
            ->expectsQuestion('Confirm password', 'different-disposable-password')->assertExitCode(1);
        $this->assertDatabaseCount('users', 0);
        config(['white-label.enabled' => false]);
        $this->artisan('white-label:preflight')->assertExitCode(1);
        $this->artisan('white-label:install', ['email' => 'owner@atlas.example'])->assertExitCode(1);
    }

    public function test_licensing_never_fabricates_a_commercial_grant_or_disables_core(): void
    {
        $status = app(LicenseProvider::class)->status();
        $this->assertFalse($status['commercial_license_issued']);
        $this->assertTrue($status['core_available']);
        $this->get('/')->assertOk();
    }

    public function test_html_login_failure_generates_signal_without_storing_password(): void
    {
        app(MonitoringSettings::class)->save(['detection' => true]);
        $this->post('/secure-access/login', ['email' => 'unknown@atlas.example', 'password' => 'sensitive-password-value'])->assertRedirect();
        $event = DB::table('white_label_security_events')->sole();
        $this->assertSame('login_failure', $event->kind);
        $this->assertStringNotContainsString('sensitive-password-value', json_encode($event));
    }
}
