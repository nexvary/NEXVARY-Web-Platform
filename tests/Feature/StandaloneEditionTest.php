<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class StandaloneEditionTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication(): Application
    {
        $settings = [
            'NEXVARY_EDITION' => 'mail-center',
            'NEXVARY_MAIL_DATABASE' => ':memory:',
            'DB_URL' => 'sqlite:///unrelated.sqlite',
        ];
        $previous = $_ENV;
        $server = $_SERVER;
        try {
            $_ENV = array_replace($_ENV, $settings);
            $_SERVER = array_replace($_SERVER, $settings);

            return parent::createApplication();
        } finally {
            $_ENV = $previous;
            $_SERVER = $server;
        }
    }

    public function test_standalone_registers_only_product_routes_and_uses_its_own_sqlite_connection(): void
    {
        $this->assertSame('mail-standalone', DB::getDefaultConnection());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertNull(config('database.connections.mail-standalone.url'));
        $this->assertSame('nexvary_mail_session', config('session.cookie'));
        $this->assertNull(config('session.domain'));
        foreach (['admin.content', 'admin.research', 'admin.contacts', 'admin.redirects.index',
            'admin.settings.update', 'api.deployments.publish', 'redirect.short-link', 'contact'] as $name) {
            $this->assertFalse(Route::has($name), $name);
        }

        $this->withoutVite();
        $this->actingAs($owner = $this->user('owner'));
        $this->assertFalse($owner->can('manage-redirects'));
        foreach (['/our-work', '/apps', '/contact', '/sitemap.xml', '/secure-control/our-work',
            '/secure-control/deployments', '/secure-control/content', '/secure-control/redirects', '/secure-control/contacts'] as $path) {
            $this->get($path)->assertNotFound();
        }
        $this->post('/api/deployments/publish')->assertNotFound();
        $this->post('/secure-control/settings')->assertMethodNotAllowed();
        $this->get('/')->assertRedirect('/secure-control');
        $this->get('/secure-control')->assertRedirect('/secure-control/mail-center/statistics');
        $this->get('/secure-control/mail-center/statistics?lang=ar')->assertInertia(
            fn (Assert $page) => $page->component('admin/mail-center/dashboard')->where('edition', 'mail-center')->where('locale', 'ar')
        );
        foreach (['users', 'sessions', 'security', 'safescan', 'audit', 'languages', 'updates', 'settings', 'mail-center/library/contacts'] as $path) {
            $this->get('/secure-control/'.$path)->assertOk();
        }
    }

    public function test_admin_cannot_access_owner_mailbox(): void
    {
        $this->get('/secure-control/mail-center')->assertRedirect('/secure-access/login');
        $this->actingAs($this->user('admin'));
        $this->get('/secure-control')->assertRedirect('/secure-control/security');
        $this->get('/secure-control/mail-center')->assertForbidden();
        $this->get('/secure-control/settings')->assertForbidden();
        foreach (['check', 'install', 'rollback', 'backup'] as $operation) {
            $this->post('/secure-control/updates/'.$operation)->assertForbidden();
        }
        $this->actingAs($this->user('owner'))->post('/secure-control/updates/rollback')
            ->assertRedirect('/secure-access/user/confirm-password');
    }

    public function test_owner_password_login_requires_configured_two_factor_challenge(): void
    {
        $this->withoutVite();
        $owner = $this->user('owner');
        $owner->forceFill([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['synthetic-recovery-code'], JSON_THROW_ON_ERROR)),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->get('/secure-access/login')->assertInertia(
            fn (Assert $page) => $page->component('auth/login')->where('edition', 'mail-center')
        );
        $this->post('/secure-access/login', ['email' => $owner->email, 'password' => 'standalone-test-password'])
            ->assertRedirect('/secure-access/two-factor-challenge');
        $this->assertGuest();

        $this->post('/secure-access/two-factor-challenge', ['recovery_code' => 'synthetic-recovery-code'])
            ->assertRedirect('/secure-control');
        $this->assertAuthenticatedAs($owner);
        $this->assertNotContains('synthetic-recovery-code', $owner->fresh()->recoveryCodes());
    }

    private function user(string $role): User
    {
        return User::query()->create([
            'name' => 'Standalone fixture',
            'email' => $role.'@example.test',
            'email_verified_at' => now(),
            'password' => 'standalone-test-password',
            'role' => $role,
            'is_admin' => true,
        ]);
    }
}
