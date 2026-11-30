<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\MailCenter\Domains\DnsLookup;
use App\Models\MailAccount;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use App\Models\MailIdentity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MailCenterPostmarkTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER = 'https://api.postmarkapp.com/server';

    private const SEND = 'https://api.postmarkapp.com/email';

    private const TOKEN = 'disposable-server-test-token';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
    }

    public function test_postmark_linking_requires_owner_confirmation_and_dns_proof_and_encrypts_the_token(): void
    {
        $owner = $this->owner();
        $dns = $this->dns($owner);
        Http::fake([self::SERVER => Http::sequence()->push([], 401)->push(['ID' => 1234])]);
        $route = route('admin.mail-center.accounts.postmark.store');
        $data = ['address' => 'sender@example.test', 'mail_provider_token' => self::TOKEN];

        $this->actingAs($owner)->postJson($route, $data)->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => now()->unix()])
            ->postJson($route, $data)->assertUnprocessable()->assertJsonValidationErrors('address');
        Http::assertNothingSent();

        $dns->published = true;
        $this->from(route('admin.mail-center.accounts.index'))->post($route, $data)
            ->assertSessionHasErrors('mail_provider_token')->assertSessionMissing('_old_input.mail_provider_token');
        $this->post($route, $data)->assertSessionHas('mail.account.result', 'linked');
        $account = MailAccount::query()->sole();
        $this->assertSame('postmark', $account->provider);
        $this->assertStringNotContainsString(self::TOKEN, DB::table('mail_accounts')->value('credentials'));

        $this->get(route('admin.mail-center.accounts.index'))->assertInertia(fn (Assert $page) => $page
            ->where('accounts.0.sendOnly', true)->where('accounts.0.provider', 'Postmark'))
            ->assertDontSee(self::TOKEN);
        $this->get(route('admin.mail-center.inbox.index'))->assertInertia(fn (Assert $page) => $page->has('accounts', 0));
        Http::assertSent(fn (Request $request): bool => $request->url() === self::SERVER
            && $request->method() === 'GET' && $request->hasHeader('X-Postmark-Server-Token', self::TOKEN));
    }

    public function test_postmark_dispatches_only_confirmed_sender_identity_and_preserves_privacy_and_throttling(): void
    {
        $owner = $this->owner();
        $dns = $this->dns($owner);
        $dns->published = true;
        Http::fake([
            self::SERVER => Http::response(['ID' => 1234]),
            self::SEND => Http::sequence()
                ->push([], 429, ['Retry-After' => '60'])
                ->push(['ErrorCode' => 0, 'MessageID' => 'fixture-accepted-id']),
        ]);
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => now()->unix()])
            ->post(route('admin.mail-center.accounts.postmark.store'), [
                'address' => 'sender@example.test', 'mail_provider_token' => self::TOKEN,
            ])->assertSessionHasNoErrors();
        $account = MailAccount::query()->sole();
        $identity = MailIdentity::query()->create([
            'mail_account_id' => $account->id, 'label' => 'Postmark sender', 'display_name' => 'Independent',
            'locale' => 'en', 'active' => true,
        ]);
        $draft = $this->draft($owner);
        $draft->attachments()->create([
            'name' => 'notes.txt', 'media_type' => 'text/plain', 'size' => 9, 'contents' => base64_encode('Test file'),
        ]);
        $this->queue($draft, $identity);
        Http::assertSentCount(1);
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $delivery = MailDelivery::query()->sole();
        $this->assertSame('queued', $delivery->state);
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(2);
        $this->travel(121)->seconds();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(3);
        $this->assertSame('accepted', $delivery->refresh()->state);
        Http::assertSent(function (Request $request): bool {
            if ($request->url() !== self::SEND) {
                return false;
            }
            $this->assertStringContainsString('sender@example.test', $request['From']);
            $this->assertSame('hidden@example.test', $request['Bcc']);
            $this->assertFalse($request['TrackOpens']);
            $this->assertSame('None', $request['TrackLinks']);
            $this->assertSame('outbound', $request['MessageStream']);
            $this->assertStringContainsString('<strong>Private text</strong>', $request['HtmlBody']);
            $this->assertSame('notes.txt', $request['Attachments'][0]['Name']);
            $this->assertStringNotContainsStringIgnoringCase('NEXVARY', $request['HtmlBody']);

            return true;
        });

        $another = $this->draft($owner);
        $this->queue($another, $identity);
        $dns->published = false;
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(3);
        $this->assertSame('failed', MailDelivery::query()->where('draft_id', $another->id)->sole()->state);
    }

    private function owner(): User
    {
        return User::query()->create([
            'name' => 'Provider fixture', 'email' => 'owner-postmark@example.test',
            'email_verified_at' => now(), 'password' => 'disposable-provider-password', 'role' => 'owner', 'is_admin' => true,
        ]);
    }

    private function dns(User $owner): DnsLookup
    {
        $lookup = new class($owner->id) extends DnsLookup
        {
            public bool $published = false;

            public function __construct(private readonly int $owner) {}

            public function records(string $host, int $type): ?array
            {
                return $this->published && $host === '_nexvary-mail.example.test' && $type === DNS_TXT
                    ? [['txt' => 'nexvary-mail-verification='.hash_hmac('sha256', 'domain:v1:'.$this->owner.':example.test', (string) config('app.key'))]]
                    : [];
            }
        };
        $this->app->instance(DnsLookup::class, $lookup);

        return $lookup;
    }

    private function draft(User $owner): MailDraft
    {
        $draft = new MailDraft([
            'subject' => 'Independent message', 'body' => '**Private text**', 'body_format' => MailDraft::FORMATTED,
            'recipients' => ['public@example.test'], 'recipient_groups' => ['cc' => [], 'bcc' => ['hidden@example.test']],
        ]);
        $draft->user_id = $owner->id;
        $draft->save();

        return $draft;
    }

    private function queue(MailDraft $draft, MailIdentity $identity): void
    {
        $preview = $this->get(route('admin.mail-center.privacy', ['draft' => $draft, 'identity' => $identity]))->assertOk();
        $this->post(route('admin.mail-center.outbox.queue', $draft), [
            'identity' => $identity->id, 'confirm_delivery' => true, 'delivery_token' => $preview->inertiaProps('deliveryToken'),
        ])->assertSessionHasNoErrors();
    }
}
