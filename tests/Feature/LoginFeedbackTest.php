<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class LoginFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function inertiaHeaders(): array
    {
        $headers = ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest'];
        if (is_file(public_path('build/manifest.json'))) {
            $headers['X-Inertia-Version'] = hash_file('xxh128', public_path('build/manifest.json'));
        }

        return $headers;
    }

    public function test_invalid_login_error_reaches_the_inertia_page(): void
    {
        $this->withoutVite();
        $this->from('/secure-access/login')->post('/secure-access/login', [
            'email' => 'missing@example.test', 'password' => 'incorrect-password',
        ])->assertSessionHasErrors('email');
        $this->get('/secure-access/login', $this->inertiaHeaders())
            ->assertOk()->assertJsonPath('props.errors.email', 'The email address or password is incorrect.');
        $this->assertGuest();
    }

    public function test_non_admin_receives_an_explicit_access_error(): void
    {
        $this->withoutVite();
        User::query()->create(['name' => 'Viewer', 'email' => 'viewer@example.test', 'password' => Hash::make('test-password-123'), 'is_admin' => false, 'role' => 'viewer']);
        $this->from('/secure-access/login')->post('/secure-access/login', ['email' => 'viewer@example.test', 'password' => 'test-password-123'])
            ->assertSessionHasErrors('email');
        $this->get('/secure-access/login', $this->inertiaHeaders())
            ->assertJsonPath('props.errors.email', 'This account does not have administrative access.');
        $this->assertGuest();
    }

    public function test_owner_can_sign_in_and_reach_the_update_page(): void
    {
        $this->withoutVite();
        $owner = User::query()->create(['name' => 'Owner', 'email' => 'owner-login@example.test', 'password' => Hash::make('test-password-123'), 'email_verified_at' => now(), 'is_admin' => true, 'role' => 'owner']);
        $this->post('/secure-access/login', ['email' => $owner->email, 'password' => 'test-password-123'])->assertRedirect('/secure-control');
        $this->assertAuthenticatedAs($owner);
        $this->get('/secure-control/updates')->assertOk();
    }
}
