<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ChangeOwnPasswordTest extends TestCase
{
    use RefreshDatabase;

    private const CURRENT_PASSWORD = 'test-current-password';

    private const NEW_PASSWORD = 'test-new-password';

    public function test_owner_can_change_only_their_own_password(): void
    {
        $owner = $this->owner('owner@example.test');
        $other = $this->owner('other@example.test');
        $owner->setRememberToken('previous-test-token');
        $owner->save();

        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()])
            ->put(route('admin.users.password.update'), [
                'current_password' => self::CURRENT_PASSWORD,
                'password' => self::NEW_PASSWORD,
                'password_confirmation' => self::NEW_PASSWORD,
                'user_id' => $other->id,
            ])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('password_changed', true)
            ->assertSessionMissing('auth.password_confirmed_at');

        $this->assertAuthenticatedAs($owner);
        $owner->refresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $owner->getAuthPassword()));
        $this->assertFalse(Hash::check(self::CURRENT_PASSWORD, $owner->getAuthPassword()));
        $this->assertNotSame('previous-test-token', $owner->getRememberToken());
        $this->assertTrue(Hash::check(self::CURRENT_PASSWORD, $other->refresh()->getAuthPassword()));
    }

    public function test_owner_must_supply_the_correct_current_password_and_matching_confirmation(): void
    {
        $owner = $this->owner('owner@example.test');
        $url = route('admin.users.password.update');
        $data = [
            'current_password' => self::CURRENT_PASSWORD,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ];

        $this->actingAs($owner)->putJson($url, ['current_password' => 'incorrect'] + $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->putJson($url, ['password_confirmation' => 'different'] + $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertTrue(Hash::check(self::CURRENT_PASSWORD, $owner->refresh()->getAuthPassword()));
    }

    public function test_guests_cannot_change_a_password(): void
    {
        $this->putJson(route('admin.users.password.update'))->assertUnauthorized();
    }

    private function owner(string $email): User
    {
        return User::query()->create([
            'name' => 'Test owner',
            'email' => $email,
            'email_verified_at' => now(),
            'password' => Hash::make(self::CURRENT_PASSWORD),
            'role' => 'owner',
            'is_admin' => true,
        ]);
    }
}
