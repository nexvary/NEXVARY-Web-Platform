<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MailCenterAccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_select_one_default_and_pause_account_operations(): void
    {
        $this->withoutVite();
        Http::preventStrayRequests();
        Http::fake();
        $owner = $this->owner('owner');
        $other = $this->owner('other');
        $first = $this->account($owner, 'first');
        $second = $this->account($owner, 'second');
        $default = fn (MailAccount $item): string => route('admin.mail-center.accounts.default', $item);
        $enabled = fn (MailAccount $item): string => route('admin.mail-center.accounts.enabled', $item);
        $this->actingAs($other)->patchJson($enabled($first), ['enabled' => false])->assertNotFound();
        $this->postJson($default($first))->assertNotFound();

        $this->actingAs($owner)->post($default($first))->assertRedirect();
        $this->post($default($second))->assertRedirect();
        $this->assertDatabaseCount('mail_account_preferences', 1);
        $this->assertSame($second->id, DB::table('mail_account_preferences')->value('mail_account_id'));

        $this->patch($enabled($second), ['enabled' => false])->assertRedirect();
        $this->assertFalse($second->refresh()->enabled);
        $this->assertDatabaseCount('mail_account_preferences', 0);
        $this->postJson($default($second))->assertNotFound();
        $this->postJson(route('admin.mail-center.inbox.sync', $second))->assertNotFound();
        Http::assertNothingSent();

        $this->get(route('admin.mail-center.accounts.index'))
            ->assertInertia(fn (Assert $page) => $page->where('accounts.1.enabled', false)->where('accounts.1.isDefault', false));
        $this->patch($enabled($second), ['enabled' => true])->assertRedirect();
        $this->assertTrue($second->refresh()->enabled);
        $this->post($default($second))->assertRedirect();
        $this->assertSame($second->id, DB::table('mail_account_preferences')->value('mail_account_id'));
    }

    private function owner(string $name): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => $name.'-settings@example.test',
            'email_verified_at' => now(),
            'password' => 'account-settings-test-password',
            'role' => 'owner',
            'is_admin' => true,
        ]);
    }

    private function account(User $owner, string $name): MailAccount
    {
        return MailAccount::query()->create([
            'user_id' => $owner->id,
            'provider' => 'google',
            'address' => $name.'@example.test',
            'credentials' => ['access_token' => 'test-access'],
            'remote_id_hash' => hash('sha256', $name),
            'access_expires_at' => now()->addHour(),
        ]);
    }
}
