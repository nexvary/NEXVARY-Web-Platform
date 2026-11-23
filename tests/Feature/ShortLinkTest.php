<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ShortLinkTest extends TestCase
{
    use RefreshDatabase;

    private const PANEL = '/secure-control/redirects';

    private function account(string $role = 'owner'): User
    {
        return User::query()->create([
            'name' => 'Redirect QA account',
            'email' => $role.'@example.test',
            'password' => 'redirect-test-fixture-only',
            'email_verified_at' => now(),
            'role' => $role,
            'is_admin' => true,
        ]);
    }

    private function fields(array $overrides = []): array
    {
        return array_replace([
            'slug' => 'partner-link',
            'destination' => 'https://orcid.org/0009-0004-6718-2360',
            'type' => 302,
            'active' => true,
            'description' => 'Partner link',
        ], $overrides);
    }

    public function test_owner_manages_redirects_and_changes_apply_immediately(): void
    {
        $this->withoutVite();
        $owner = $this->account();
        $this->actingAs($owner)->from(self::PANEL)->post(self::PANEL, $this->fields())->assertRedirect(self::PANEL);
        $link = ShortLink::query()->sole();
        $url = self::PANEL.'/'.$link->id;
        $this->get(self::PANEL)->assertOk();
        $this->app['auth']->forgetGuards();

        $this->get('/partner-link')->assertStatus(302)->assertHeader('Location', $link->title);
        $this->head('/partner-link')->assertStatus(302)->assertHeader('Location', $link->title);
        $this->assertSame(1, $link->fresh()->body['visits']);

        $destination = 'https://www.iana.org/domains';
        $this->actingAs($owner)->from(self::PANEL)->put($url, $this->fields([
            'destination' => $destination,
            'type' => 301,
        ]))->assertRedirect(self::PANEL);

        $this->get('/partner-link')->assertStatus(301)->assertHeader('Location', $destination);
        $this->patch($url.'/status', ['active' => false])->assertRedirect();
        $this->get('/partner-link')->assertNotFound();
        $this->patch($url.'/status', ['active' => true])->assertRedirect();
        $this->head('/partner-link')->assertStatus(301)->assertHeader('Location', $destination);
        $this->delete($url)->assertRedirect();
        $this->get('/partner-link')->assertNotFound();

        foreach (['created', 'updated', 'deactivated', 'activated', 'deleted'] as $event) {
            $this->assertDatabaseHas('security_audit_events', ['event' => 'redirect.'.$event, 'actor_user_id' => $owner->id]);
        }
    }

    public function test_non_owner_has_no_access_and_content_editor_cannot_write_redirect_records(): void
    {
        $this->get(self::PANEL)->assertRedirect();
        $this->actingAs($this->account('admin'));
        $this->get(self::PANEL)->assertForbidden();
        $this->post(self::PANEL, $this->fields())->assertForbidden();
        $this->post('/secure-control/content', [
            'key' => 'redirect.partner-link', 'locale' => 'en', 'title' => 'https://orcid.org',
            'body' => '{}', 'is_published' => true,
        ])->assertUnprocessable();
    }

    public function test_duplicate_reserved_and_malformed_values_are_rejected(): void
    {
        $this->actingAs($this->account())->from(self::PANEL);
        $this->post(self::PANEL, $this->fields())->assertSessionHasNoErrors();
        $this->post(self::PANEL, $this->fields())->assertSessionHasErrors('slug');

        foreach (['orcid', 'research', 'api', 'up', 'health', 'services', 'secure-access', 'secure-control', 'assets', 'a/b', 'UPPER'] as $slug) {
            $this->post(self::PANEL, $this->fields(['slug' => $slug]))->assertSessionHasErrors('slug');
        }

        foreach (['//orcid.org', 'http://orcid.org', 'javascript:alert(1)', 'https://127.0.0.1',
            'https://[::1]', 'https://server.internal', 'https://orcid.org:8443', 'https://owner:password@orcid.org',
            'https://www.nexvary.com/partner-link', 'https://orcid.org/%0d%0a'] as $destination) {
            $this->post(self::PANEL, $this->fields(['destination' => $destination]))->assertSessionHasErrors('destination');
        }
    }

    public function test_cached_routes_preserve_existing_routes_and_resolve_short_links(): void
    {
        $path = sys_get_temp_dir().'/nexvary-short-links-'.bin2hex(random_bytes(12)).'.php';
        $previous = $_ENV['APP_ROUTES_CACHE'] ?? null;
        $_ENV['APP_ROUTES_CACHE'] = $path;
        try {
            $this->artisan('route:cache')->assertSuccessful();
            $this->refreshApplication();
            $this->artisan('migrate', ['--force' => true])->assertSuccessful();
            ShortLink::query()->create([
                'key' => 'redirect.partner-link', 'locale' => ShortLink::LOCALE,
                'title' => 'https://orcid.org', 'body' => ['type' => 302], 'is_published' => true,
            ]);
            $this->withoutVite();

            $this->assertTrue($this->app->routesAreCached());
            $this->get('/')->assertOk();
            $this->get('/health')->assertOk();
            $this->get('/orcid')->assertStatus(301)->assertHeader('Location', 'https://orcid.org/0009-0004-6718-2360');
            $this->head('/partner-link')->assertStatus(302)->assertHeader('Location', 'https://orcid.org');
            $this->get('/no-such-short-link')->assertNotFound();
        } finally {
            if (is_file($path)) {
                unlink($path);
            }

            if ($previous === null) {
                unset($_ENV['APP_ROUTES_CACHE']);
            } else {
                $_ENV['APP_ROUTES_CACHE'] = $previous;
            }
        }
    }
}
