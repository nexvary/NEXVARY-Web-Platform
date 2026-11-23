<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class OrcidRedirectTest extends TestCase
{
    private const DESTINATION = 'https://orcid.org/0009-0004-6718-2360';

    public function test_public_get_and_head_requests_redirect_permanently_to_orcid(): void
    {
        $this->assertGuest();

        $this->get('/orcid')->assertStatus(301)->assertHeader('Location', self::DESTINATION);
        $this->head('/orcid')->assertStatus(301)->assertHeader('Location', self::DESTINATION);
    }

    public function test_orcid_redirect_is_available_after_caching_routes(): void
    {
        $cachePath = sys_get_temp_dir().'/nexvary-routes-'.bin2hex(random_bytes(12)).'.php';
        $previousCachePath = $_ENV['APP_ROUTES_CACHE'] ?? null;
        $_ENV['APP_ROUTES_CACHE'] = $cachePath;

        try {
            $this->artisan('route:cache')->assertSuccessful();
            $this->refreshApplication();

            $this->assertTrue($this->app->routesAreCached());
            $this->get('/orcid')->assertStatus(301)->assertHeader('Location', self::DESTINATION);
            $this->head('/orcid')->assertStatus(301)->assertHeader('Location', self::DESTINATION);
        } finally {
            if (is_file($cachePath)) {
                unlink($cachePath);
            }

            if ($previousCachePath === null) {
                unset($_ENV['APP_ROUTES_CACHE']);
            } else {
                $_ENV['APP_ROUTES_CACHE'] = $previousCachePath;
            }
        }
    }
}
