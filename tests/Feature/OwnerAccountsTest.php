<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class OwnerAccountsTest extends TestCase
{
    use RefreshDatabase;

    private function owner(string $role = 'owner'): User
    {
        return User::query()->create(['name' => 'Current owner', 'email' => 'current@example.test', 'password' => 'current-owner-password', 'role' => $role, 'is_admin' => true, 'email_verified_at' => now()]);
    }

    private function payload(): array
    {
        return ['name' => 'Second owner', 'email' => ' SECOND@example.test ', 'password' => 'independent-secret-password', 'password_confirmation' => 'independent-secret-password', 'role' => 'owner', 'current_password' => 'current-owner-password', 'identity_confirmed' => true];
    }

    public function test_owner_creates_independent_owner_with_hashed_password_and_safe_audit(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->from('/secure-control/users')->post('/secure-control/users', $this->payload())->assertRedirect('/secure-control/users')->assertSessionHasNoErrors();
        $second = User::query()->where('email', 'second@example.test')->firstOrFail();
        self::assertTrue($second->is_admin);
        self::assertSame('owner', $second->role);
        self::assertNotNull($second->email_verified_at);
        self::assertTrue(Hash::check('independent-secret-password', $second->password));
        self::assertTrue(Hash::check('current-owner-password', $owner->refresh()->password));
        $audit = DB::table('security_audit_events')->where('event', 'admin.account.created')->first();
        self::assertNotNull($audit);
        self::assertStringNotContainsString('password', $audit->metadata);
        $this->withoutVite()->actingAs($second)->get('/secure-control/')->assertOk();
    }

    public function test_non_owner_cannot_create_an_owner_or_admin(): void
    {
        $this->actingAs($this->owner('admin'))->post('/secure-control/users', $this->payload())->assertForbidden();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_creation_requires_password_confirmation_identity_and_unique_email(): void
    {
        $this->actingAs($this->owner());
        foreach ([['current_password' => 'wrong'], ['password_confirmation' => 'mismatch'], ['identity_confirmed' => false], ['email' => 'current@example.test'], ['role' => 'superuser']] as $invalid) {
            $this->post('/secure-control/users', array_replace($this->payload(), $invalid))->assertSessionHasErrors(array_key_first($invalid) === 'password_confirmation' ? 'password' : array_key_first($invalid));
        }
        $this->assertDatabaseCount('users', 1);
    }

    public function test_creation_derives_permissions_from_selected_role(): void
    {
        $this->actingAs($this->owner())->post('/secure-control/users', array_replace($this->payload(), ['role' => 'viewer', 'is_admin' => true]))->assertRedirect()->assertSessionHasNoErrors();
        self::assertFalse(User::query()->where('email', 'second@example.test')->firstOrFail()->is_admin);
    }

    public function test_homepage_never_loads_mesh_while_internal_pages_do(): void
    {
        $this->withoutVite();
        foreach (['en', 'ar'] as $locale) {
            $this->followingRedirects()->get('/?lang='.$locale)->assertOk()->assertDontSee('/assets/silver-mesh')->assertDontSee('/assets/arabic-typography')->assertSee('<body class="nc-site">', false);
            $this->followingRedirects()->get('/about?lang='.$locale)->assertOk()->assertSee('/assets/silver-mesh.css')->assertSee('/assets/arabic-typography.css')->assertSee('nc-site nx-silver-mesh');
        }
    }
}
