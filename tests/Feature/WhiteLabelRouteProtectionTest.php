<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WhiteLabelRouteProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function owner(): User
    {
        return User::query()->create([
            'name' => 'Owner',
            'email' => 'owner@brand.example',
            'password' => 'example-password-1234',
            'is_admin' => true,
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);
    }

    public function test_all_siteos_routes_return_403_in_corporate_mode(): void
    {
        config(['white-label.enabled' => false]);

        $owner = $this->owner();
        $prefix = '/'.trim((string) config('nexvary.admin_prefix', 'secure-control'), '/');

        $this->actingAs($owner)->get($prefix.'/license')->assertForbidden();
        $this->actingAs($owner)->get($prefix.'/siteos-updates')->assertForbidden();
        $this->actingAs($owner)->post($prefix.'/siteos-updates/check')->assertForbidden();
        $this->actingAs($owner)->post($prefix.'/siteos-updates/install')->assertForbidden();
        $this->actingAs($owner)->post($prefix.'/siteos-updates/rollback')->assertForbidden();
    }

    public function test_siteos_routes_not_blocked_by_brand_guard_in_independent_mode(): void
    {
        config([
            'white-label.enabled' => true,
            'white-label.name' => 'Atlas Systems',
            'white-label.origin' => 'https://atlas.example',
        ]);

        $owner = $this->owner();
        $prefix = '/'.trim((string) config('nexvary.admin_prefix', 'secure-control'), '/');

        // The EnsureIndependentBrand guard must not return 403 when brand is active.
        // Controllers may return other statuses (200, 302, 500) but not 403 from the guard.
        $this->assertNotSame(403, $this->actingAs($owner)->get($prefix.'/license')->getStatusCode());
        $this->assertNotSame(403, $this->actingAs($owner)->get($prefix.'/siteos-updates')->getStatusCode());
    }
}
