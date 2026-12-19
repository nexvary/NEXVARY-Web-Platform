<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MailAccount;
use App\Models\MailMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class MailCenterOAuthTest extends TestCase
{
    use RefreshDatabase;

    private const GOOGLE_TOKEN = 'https://oauth2.googleapis.com/token';

    private const MICROSOFT_TOKEN = 'https://login.microsoftonline.com/common/oauth2/v2.0/token';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
        config([
            'app.url' => 'https://mail.example.test',
            'mail-center.oauth.google' => ['client_id' => 'google-client-test', 'client_secret' => 'google-fixture-secret'],
            'mail-center.oauth.microsoft' => ['client_id' => 'microsoft-client-test', 'client_secret' => 'microsoft-fixture-secret'],
        ]);
    }

    public function test_google_callback_checks_pkce_and_keeps_tokens_out_of_responses_and_database_plaintext(): void
    {
        Http::fake([
            self::GOOGLE_TOKEN => Http::response($this->tokens()),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-id',
                'email' => 'mailbox@example.test',
                'email_verified' => true,
            ]),
            'https://gmail.googleapis.com/gmail/v1/users/me/profile' => Http::response([
                'emailAddress' => 'mailbox@example.test',
            ]),
        ]);
        $owner = $this->owner();
        $flow = $this->actingAs($owner)->begin('google');
        $this->assertSame('accounts.google.com', parse_url($flow['redirect'], PHP_URL_HOST));
        $this->assertSame('S256', $flow['options']['code_challenge_method']);
        $callback = route('admin.mail-center.accounts.callback', 'google', false);
        $this->assertSame('https://mail.example.test'.$callback, $flow['options']['redirect_uri']);

        $this->get($callback.'?code=provider-authorization-code&state='.$flow['options']['state'])
            ->assertRedirect(route('admin.mail-center.accounts.index'))
            ->assertSessionHas('mail.account.result', 'linked')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSessionMissing('mail.oauth.google');

        Http::assertSent(fn (Request $request): bool => $request->url() === self::GOOGLE_TOKEN
            && $request['code'] === 'provider-authorization-code'
            && rtrim(strtr(base64_encode(hash('sha256', $request['code_verifier'], true)), '+/', '-_'), '=') === $flow['options']['code_challenge']);
        Http::assertSentCount(3);
        $account = MailAccount::query()->sole();
        $this->assertSame($owner->id, $account->user_id);
        $this->assertSame('mailbox@example.test', $account->address);
        $this->assertSame('access-fixture-token', $account->credentials['access_token']);
        $this->assertSame('refresh-fixture-token', $account->credentials['refresh_token']);
        $raw = DB::table('mail_accounts')->where('id', $account->id)->first();
        $this->assertStringNotContainsString('fixture-token', $raw->credentials);
        $this->assertStringNotContainsString('mailbox@example.test', $raw->address);

        $this->get(route('admin.mail-center.accounts.index'))
            ->assertInertia(fn (Assert $page) => $page->component('admin/mail-center/accounts')
                ->where('accounts.0.address', 'mailbox@example.test')
                ->where('accounts.0.accessExpired', false)
                ->missing('accounts.0.credentials')
                ->missing('accounts.0.remote_id_hash'))
            ->assertDontSee('fixture-token')
            ->assertDontSee('fixture-secret');

        $this->get($callback.'?code=replayed&state='.$flow['options']['state'])
            ->assertSessionHas('mail.account.result', 'failed');
        Http::assertSentCount(3);
    }

    public function test_microsoft_callback_reads_the_graph_mailbox_and_deduplicates_reauthorization(): void
    {
        Http::fake([
            self::MICROSOFT_TOKEN => Http::response($this->tokens()),
            'https://graph.microsoft.com/v1.0/me*' => Http::response(['id' => 'microsoft-user-id', 'mail' => 'outlook@example.test']),
        ]);
        $owner = $this->owner();
        $this->actingAs($owner);
        foreach (range(1, 2) as $attempt) {
            $flow = $this->begin('microsoft');
            $this->assertSame('login.microsoftonline.com', parse_url($flow['redirect'], PHP_URL_HOST));
            $this->assertStringContainsString('Mail.Send', $flow['options']['scope']);
            $url = route('admin.mail-center.accounts.callback', ['provider' => 'microsoft', 'code' => 'code-'.$attempt, 'state' => $flow['options']['state']]);
            $this->get($url)->assertSessionHas('mail.account.result', 'linked');
        }

        $this->assertDatabaseCount('mail_accounts', 1);
        Http::assertSentCount(4);
        $account = MailAccount::query()->sole();
        $this->assertSame('microsoft', $account->provider);
        $this->assertSame('outlook@example.test', $account->address);

        $this->actingAs($this->owner())->get(route('admin.mail-center.accounts.index'))
            ->assertInertia(fn (Assert $page) => $page->has('accounts', 0));
    }

    public function test_unauthorized_cross_provider_expired_and_unconfigured_flows_make_no_provider_requests(): void
    {
        Http::fake();
        $url = route('admin.mail-center.accounts.connect', 'google');
        $this->postJson($url)->assertUnauthorized();
        $this->actingAs($this->owner('admin'))->postJson($url)->assertForbidden();
        $this->actingAs($this->owner())->postJson($url)->assertStatus(423);
        $flow = $this->begin('google');

        $this->get(route('admin.mail-center.accounts.callback', ['provider' => 'microsoft', 'code' => 'code', 'state' => $flow['options']['state']]))
            ->assertSessionHas('mail.account.result', 'failed');
        $this->travel(11)->minutes();
        $this->get(route('admin.mail-center.accounts.callback', ['provider' => 'google', 'code' => 'code', 'state' => $flow['options']['state']]))
            ->assertSessionHas('mail.account.result', 'failed');

        config(['mail-center.oauth.google.client_secret' => null]);
        $this->withSession(['auth.password_confirmed_at' => time()])->postJson($url)->assertNotFound();
        Http::assertNothingSent();
        $this->assertDatabaseCount('mail_accounts', 0);
    }

    #[DataProvider('providers')]
    public function test_reconnect_updates_only_the_selected_linked_mailbox(string $provider, string $tokenUrl): void
    {
        $identity = static fn (string $id): array => ['sub' => $id, 'email' => $id.'@example.test', 'email_verified' => true];
        $graph = static fn (string $id): array => ['id' => $id, 'mail' => $id.'@example.test'];
        Http::fake([
            $tokenUrl => Http::sequence()
                ->push(['access_token' => 'first-fixture-access'] + $this->tokens())
                ->push(['access_token' => 'second-fixture-access'] + $this->tokens())
                ->push(['access_token' => 'wrong-fixture-access'] + $this->tokens())
                ->push(['error' => 'authorization failed'], 400)
                ->push(['access_token' => 'reconnected-fixture-access'] + $this->tokens()),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::sequence()
                ->push($identity('first'))->push($identity('second'))->push($identity('second'))->push($identity('first')),
            'https://gmail.googleapis.com/gmail/v1/users/me/profile' => Http::sequence()
                ->push(['emailAddress' => 'first@example.test'])->push(['emailAddress' => 'second@example.test'])
                ->push(['emailAddress' => 'second@example.test'])->push(['emailAddress' => 'first@example.test']),
            'https://graph.microsoft.com/v1.0/me*' => Http::sequence()
                ->push($graph('first'))->push($graph('second'))->push($graph('second'))->push($graph('first')),
        ]);
        $owner = $this->owner();
        $this->actingAs($owner);
        $callback = fn (array $flow): string => route('admin.mail-center.accounts.callback', [
            'provider' => $provider, 'code' => 'fixture-code', 'state' => $flow['options']['state'],
        ]);
        foreach (range(1, 2) as $attempt) {
            $this->get($callback($this->begin($provider)))->assertSessionHas('mail.account.result', 'linked');
        }
        [$first, $second] = MailAccount::query()->orderBy('id')->get()->all();
        $record = MailMessage::query()->create([
            'mail_account_id' => $first->id, 'remote_id_hash' => hash('sha256', 'cached'),
            'sender' => 'sender@example.test', 'subject' => 'Cached message', 'snippet' => '',
            'unread' => true, 'received_at' => now(),
        ]);
        $this->post(route('admin.mail-center.accounts.default', $first))->assertRedirect();

        $parameters = ['provider' => $provider, 'account' => $first];
        $url = route('admin.mail-center.accounts.reconnect', $parameters);
        $this->actingAs($this->owner())->post($url)->assertNotFound();
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => 0])->postJson($url)->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('admin.mail-center.accounts.reconnect', [
                'provider' => $provider === 'google' ? 'microsoft' : 'google', 'account' => $first,
            ]))->assertNotFound();
        $this->get(route('admin.mail-center.accounts.index'))
            ->assertInertia(fn (Assert $page) => $page->has('accounts', 2)
                ->where('accounts.0.reconnectUrl', route('admin.mail-center.accounts.reconnect', $parameters, false))
                ->where('accounts.0.inboxUrl', route('admin.mail-center.inbox.index', ['account' => $first->id], false))
                ->where('accounts.0.isDefault', true));

        $wrong = $this->begin($provider, $first);
        $this->get($callback($wrong))->assertSessionHas('mail.account.result', 'reconnect_mismatch');
        $this->get($callback($wrong))->assertSessionHas('mail.account.result', 'failed');
        $this->get($callback($this->begin($provider, $first)))->assertSessionHas('mail.account.result', 'failed');
        $this->assertSame('first-fixture-access', $first->refresh()->credentials['access_token']);
        $this->assertSame('second-fixture-access', $second->refresh()->credentials['access_token']);

        $this->get($callback($this->begin($provider, $first)))->assertSessionHas('mail.account.result', 'reconnected');
        $this->assertSame('reconnected-fixture-access', $first->refresh()->credentials['access_token']);
        $this->assertSame('second-fixture-access', $second->refresh()->credentials['access_token']);
        $this->assertSame($first->id, MailAccount::defaultId($owner->id));
        $this->assertModelExists($record);
        $this->assertDatabaseCount('mail_accounts', 2);
        Http::assertSentCount($provider === 'google' ? 13 : 9);
    }

    public static function providers(): array
    {
        return ['Google' => ['google', self::GOOGLE_TOKEN], 'Microsoft' => ['microsoft', self::MICROSOFT_TOKEN]];
    }

    private function begin(string $provider, ?MailAccount $account = null): array
    {
        $url = $account === null
            ? route('admin.mail-center.accounts.connect', $provider)
            : route('admin.mail-center.accounts.reconnect', ['provider' => $provider, 'account' => $account]);
        $response = $this->withSession(['auth.password_confirmed_at' => time()])->post($url)->assertRedirect();
        $redirect = $response->headers->get('Location');
        parse_str((string) parse_url($redirect, PHP_URL_QUERY), $options);

        return ['redirect' => $redirect, 'options' => $options];
    }

    private function tokens(): array
    {
        return [
            'token_type' => 'Bearer',
            'access_token' => 'access-fixture-token',
            'refresh_token' => 'refresh-fixture-token',
            'expires_in' => 3600,
        ];
    }

    private function owner(string $role = 'owner'): User
    {
        return User::query()->create([
            'name' => 'Mail account tester',
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => 'mail-test-password-only',
            'role' => $role,
            'is_admin' => true,
        ]);
    }
}
