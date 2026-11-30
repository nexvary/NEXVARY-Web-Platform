<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\MailCenter\Domains\DnsLookup;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\MailCenter\Transport\CustomMailProbe;
use App\MailCenter\Transport\MailEndpointResolver;
use App\Models\MailAccount;
use App\Models\MailMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MailCenterCustomAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_store_encrypted_validated_smtp_and_imap_credentials(): void
    {
        $this->withoutVite();
        $probe = $this->mock(CustomMailProbe::class);
        $probe->shouldReceive('verify')->once()->with('owner-smtp@example.test', [
            'smtp_host' => 'smtp.example.test',
            'smtp_port' => 587,
            'smtp_password' => '  fixture-smtp  ',
            'imap_host' => 'imap.example.test',
            'imap_password' => 'fixture-imap',
        ]);
        $owner = $this->owner();
        $url = route('admin.mail-center.accounts.custom.store');
        $this->postJson($url, $this->payload())->assertUnauthorized();
        $this->actingAs($owner)->postJson($url, $this->payload())->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => time()])->post($url, $this->payload())->assertRedirect();

        $account = MailAccount::query()->sole();
        $this->assertSame('custom', $account->provider);
        $this->assertSame('  fixture-smtp  ', $account->credentials['smtp_password']);
        $this->assertStringNotContainsString('fixture-', DB::table('mail_accounts')->value('credentials'));
        $this->get(route('admin.mail-center.accounts.index'))
            ->assertInertia(fn (Assert $page) => $page->where('accounts.0.custom', true)->missing('accounts.0.credentials'))
            ->assertDontSee('fixture-imap');
        $this->get(route('admin.mail-center.identities.index'))
            ->assertInertia(fn (Assert $page) => $page->has('accounts', 0));
        $this->mock(MailEndpointResolver::class)->shouldReceive('resolve')->with('imap.example.test')->once()->andThrow(new ProviderAuthorizationFailed);
        $this->post(route('admin.mail-center.inbox.sync', $account))
            ->assertRedirect(route('admin.mail-center.inbox.index', ['account' => $account->id]))
            ->assertSessionHas('mail.inbox.result', 'failed');
    }

    public function test_validation_and_failed_connection_do_not_persist_or_flash_credentials(): void
    {
        $this->mock(CustomMailProbe::class)->shouldReceive('verify')->once()->andThrow(new ProviderAuthorizationFailed);
        $url = route('admin.mail-center.accounts.custom.store');
        $from = route('admin.mail-center.accounts.index');
        $this->actingAs($this->owner())->withSession(['auth.password_confirmed_at' => time()])
            ->postJson($url, ['smtp_port' => 25] + $this->payload())->assertUnprocessable()->assertJsonValidationErrors('smtp_port');
        $this->from($from)->post($url, $this->payload())->assertRedirect($from)->assertSessionHasErrors('smtp_host')
            ->assertSessionMissing('_old_input.smtp_password')
            ->assertSessionMissing('_old_input.imap_password');
        $this->assertDatabaseCount('mail_accounts', 0);
    }

    public function test_custom_sending_requires_owner_password_and_an_owner_bound_dns_record(): void
    {
        $this->withoutVite();
        $owner = $this->owner();
        $account = MailAccount::query()->create([
            'user_id' => $owner->id,
            'provider' => 'custom',
            'remote_id_hash' => hash('sha256', 'custom-fixture'),
            'address' => 'sender@Example.Test',
            'credentials' => [],
        ]);
        $url = route('admin.mail-center.accounts.verify-sender', $account);
        $default = route('admin.mail-center.accounts.default', $account);
        $makeIdentity = route('admin.mail-center.identities.store');
        $identity = [
            'mail_account_id' => $account->id,
            'label' => 'Verified SMTP',
            'mail_signature' => null,
            'locale' => 'en',
            'active' => true,
        ];
        $token = 'nexvary-mail-verification='.hash_hmac('sha256', "domain:v1:$owner->id:example.test", (string) config('app.key'));
        $dns = $this->mock(DnsLookup::class);
        $dns->shouldReceive('records')->with('_nexvary-mail.example.test', DNS_TXT)->times(3)
            ->andReturn([['txt' => 'wrong-token']], [['txt' => $token]], []);

        $this->actingAs($owner)->postJson($url)->assertStatus(423);
        $this->postJson($makeIdentity, $identity)->assertUnprocessable()->assertJsonValidationErrors('mail_account_id');
        $this->post($default)->assertNotFound();
        $this->withSession(['auth.password_confirmed_at' => time()])->post($url)->assertSessionHas('mail.account.result', 'sender_unverified');
        $this->assertNull($account->refresh()->smtp_verified_at);

        $this->post($url)->assertSessionHas('mail.account.result', 'sender_verified');
        $this->assertNotNull($account->refresh()->smtp_verified_at);
        $this->get(route('admin.mail-center.accounts.index'))->assertInertia(fn (Assert $page) => $page->where('accounts.0.senderVerified', true));
        $this->post($makeIdentity, $identity)->assertValid();
        $this->post($default)->assertRedirect();
        $this->assertSame($account->id, MailAccount::defaultId($owner->id));

        $this->post($url)->assertSessionHas('mail.account.result', 'sender_unverified');
        $this->assertNull($account->refresh()->smtp_verified_at);
        $this->assertNull(MailAccount::defaultId($owner->id));
    }

    public function test_changing_imap_hosts_resets_only_the_linked_accounts_local_cache(): void
    {
        $this->mock(CustomMailProbe::class)->shouldReceive('verify')->times(3);
        $url = route('admin.mail-center.accounts.custom.store');
        $this->actingAs($this->owner())->withSession(['auth.password_confirmed_at' => time()]);
        $this->post($url, $this->payload())->assertRedirect();
        $account = MailAccount::query()->sole();
        $account->imap_sync_cursor = ['validity' => '31', 'last' => 23];
        $account->save();
        $this->assertSame(['validity' => '31', 'last' => 23], $account->fresh()->imap_sync_cursor);
        $this->assertStringNotContainsString('validity', DB::table('mail_accounts')->value('imap_sync_cursor'));
        MailMessage::query()->create([
            'mail_account_id' => $account->id,
            'remote_id_hash' => hash('sha256', 'imap:31:23'),
            'remote_id' => 'imap:31:23',
            'sender' => 'sender@example.test',
            'subject' => 'Original host',
            'snippet' => '',
            'received_at' => now(),
            'unread' => true,
        ]);

        $this->post($url, ['imap_password' => 'replacement-password'] + $this->payload())->assertRedirect();
        $this->assertNotNull($account->refresh()->imap_sync_cursor);
        $this->assertDatabaseCount('mail_messages', 1);

        $this->post($url, ['imap_host' => 'different.example.test'] + $this->payload())->assertRedirect();
        $this->assertNull($account->refresh()->imap_sync_cursor);
        $this->assertDatabaseMissing('mail_messages', ['mail_account_id' => $account->id]);
    }

    private function owner(): User
    {
        return User::query()->create([
            'name' => 'Transport fixture',
            'email' => 'smtp-test-owner@example.test',
            'email_verified_at' => now(),
            'password' => 'fixture-account-password',
            'role' => 'owner',
            'is_admin' => true,
        ]);
    }

    private function payload(): array
    {
        return [
            'address' => 'owner-smtp@example.test',
            'smtp_host' => 'smtp.example.test',
            'smtp_port' => 587,
            'smtp_password' => '  fixture-smtp  ',
            'imap_host' => 'imap.example.test',
            'imap_password' => 'fixture-imap',
        ];
    }
}
