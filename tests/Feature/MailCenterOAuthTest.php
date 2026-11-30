<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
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

    private function begin(string $provider): array
    {
        $response = $this->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('admin.mail-center.accounts.connect', $provider))
            ->assertRedirect();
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
