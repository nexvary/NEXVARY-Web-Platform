<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\MailCenter\Confidential\ConfidentialMessage;
use App\MailCenter\Confidential\ConfidentialMessages;
use App\MailCenter\Confidential\ConfidentialRetention;
use App\MailCenter\Domains\DnsLookup;
use App\Models\MailAccount;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

final class MailCenterConfidentialTest extends TestCase
{
    use RefreshDatabase;

    public function test_confidential_content_is_encrypted_and_can_be_opened_once(): void
    {
        $messages = $this->messages();
        $link = $messages->create($this->ownerId(), 'Private subject', 'Private body', 900, true, 1);
        $row = DB::table('mail_confidential_messages')->sole();
        $this->assertNull($row->first_opened_at);
        $this->assertNull($row->expires_at);
        $this->assertStringNotContainsString('Private body', $row->payload);
        $this->assertSame(hash('sha256', $link['token']), $row->token_hash);
        $this->assertArrayNotHasKey('payload', ConfidentialMessage::query()->sole()->toArray());
        $this->assertNull($messages->redeem(str_repeat('f', 64)));

        $this->travel(1)->hours();
        $this->assertSame(['subject' => 'Private subject', 'body' => 'Private body'], $messages->redeem($link['token']));
        $this->assertNull($messages->redeem($link['token']));
        $row = DB::table('mail_confidential_messages')->sole();
        $this->assertSame(1, $row->open_count);
        $this->assertSame(900, $row->expires_at - $row->first_opened_at);
    }

    public function test_expiration_is_inclusive_and_first_open_cannot_extend_the_absolute_limit(): void
    {
        $this->freezeTime();
        $messages = $this->messages();
        $owner = $this->ownerId();
        $normal = $messages->create($owner, 'Scheduled expiry', 'Body', 900, false, null);
        $delayed = $messages->create($owner, 'First-open expiry', 'Body', 900, true, null);
        $this->travel(900)->seconds();
        $this->assertNull($messages->redeem($normal['token']));

        $this->travel(ConfidentialMessages::MAX_SECONDS - 901)->seconds();
        $this->assertNotNull($messages->redeem($delayed['token']));
        $row = DB::table('mail_confidential_messages')->where('id', $delayed['id'])->sole();
        $this->assertSame($row->absolute_expiry, $row->expires_at);
        $this->travel(1)->seconds();
        $this->assertNull($messages->redeem($delayed['token']));
    }

    public function test_revocation_is_owner_scoped_and_idempotent(): void
    {
        $messages = $this->messages();
        $owner = $this->ownerId();
        $other = $this->ownerId();
        $link = $messages->create($owner, 'Subject', 'Body', 900, false, 3);
        try {
            $messages->revoke($other, $link['id']);
            $this->fail('A different owner revoked the message.');
        } catch (ModelNotFoundException) {
            $this->assertNotNull($messages->redeem($link['token']));
        }

        $messages->revoke($owner, $link['id']);
        $revokedAt = DB::table('mail_confidential_messages')->value('revoked_at');
        $this->travel(1)->minute();
        $messages->revoke($owner, $link['id']);
        $this->assertSame($revokedAt, DB::table('mail_confidential_messages')->value('revoked_at'));
        $this->assertNull($messages->redeem($link['token']));
    }

    public function test_website_edition_cannot_use_confidential_storage(): void
    {
        $this->assertFalse(Schema::hasTable('mail_confidential_messages'));
        config(['mail-center.confidential' => true]);
        $messages = app(ConfidentialMessages::class);
        $this->expectException(NotFoundHttpException::class);

        $messages->redeem(str_repeat('f', 64));
    }

    public function test_reader_only_redeems_on_an_explicit_https_post(): void
    {
        $messages = $this->messages();
        config(['app.url' => 'https://reader.example.test']);
        Route::middleware('web')->group(base_path('routes/mail-center-confidential.php'));
        Route::getRoutes()->refreshNameLookups();
        $link = $messages->create($this->ownerId(), 'Private subject', '<script>Private body</script>', 900, true, 1);
        $url = 'https://reader.example.test/confidential/read';
        $this->get($url.'?lang=ar')->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private')
            ->assertSee('dir="rtl"', false)
            ->assertDontSee('Private subject');
        $this->call('HEAD', $url)->assertOk();
        $this->assertSame(0, DB::table('mail_confidential_messages')->value('open_count'));
        $this->post('http://reader.example.test/confidential/read', ['access_token' => $link['token']])->assertNotFound();
        $this->post('https://foreign.example.test/confidential/read', ['access_token' => $link['token']])->assertNotFound();
        $this->post($url, ['access_token' => $link['token']])->assertOk()
            ->assertSee('Private subject')
            ->assertSee('<script>Private body</script>')
            ->assertDontSee('<script>Private body</script>', false)
            ->assertDontSee($link['token']);
        $this->post($url, ['access_token' => $link['token']])->assertNotFound()->assertDontSee('Private subject');
    }

    public function test_owner_can_issue_a_link_from_a_saved_draft_and_revoke_it(): void
    {
        $this->withoutVite();
        $this->messages();
        config(['app.url' => 'https://reader.example.test']);
        Route::middleware('web')->group(base_path('routes/mail-center-confidential.php'));
        Route::middleware('web')->group(base_path('routes/mail-center.php'));
        Route::getRoutes()->refreshNameLookups();
        $owner = User::query()->findOrFail($this->ownerId());
        $owner->forceFill(['email_verified_at' => now()])->save();
        $other = User::query()->findOrFail($this->ownerId());
        $other->forceFill(['email_verified_at' => now()])->save();
        $draft = MailDraft::query()->forceCreate([
            'user_id' => $owner->id,
            'subject' => 'Synthetic confidential subject',
            'body' => 'Synthetic confidential body',
        ]);
        $origin = 'https://reader.example.test';
        $issue = $origin.route('admin.mail-center.confidential.store', $draft, false);
        $index = $origin.route('admin.mail-center.confidential.index', absolute: false);
        $options = ['minutes' => '15', 'one_time' => true, 'start_on_open' => false];
        $this->actingAs($other)->post($issue, $options)->assertNotFound();
        $this->actingAs($owner)->post($issue, $options)->assertRedirect($index);
        $page = $this->get($index)->assertInertia(fn (Assert $page) => $page
            ->has('records.data', 1)->where('records.data.0.status', 'unopened')
            ->missing('records.data.0.payload'));
        $link = $page->inertiaProps('issued');
        $this->assertMatchesRegularExpression('~^https://reader\.example\.test/confidential/read#[a-f0-9]{64}$~', $link);
        $this->get($index)->assertInertia(fn (Assert $page) => $page->where('issued', null));
        $this->assertDatabaseCount('mail_deliveries', 0);
        $revoke = $origin.$page->inertiaProps('records.data.0.revokeUrl');
        $this->actingAs($other)->delete($revoke)->assertNotFound();
        $this->actingAs($owner)->from($index)->delete($revoke)->assertRedirect($index);
        $this->assertDatabaseHas('security_audit_events', [
            'event' => 'mail.confidential.revoked',
            'metadata' => json_encode(['message_id' => $page->inertiaProps('records.data.0.id')]),
        ]);
        $this->get($index)->assertInertia(fn (Assert $page) => $page->where('records.data.0.status', 'revoked'));
        $this->post($origin.'/confidential/read', ['access_token' => parse_url($link, PHP_URL_FRAGMENT)])
            ->assertNotFound()->assertDontSee($draft->body);
    }

    public function test_password_protects_sanitized_rich_content_and_wrong_password_does_not_consume_access(): void
    {
        $this->withoutVite();
        $this->messages();
        config(['app.url' => 'https://reader.example.test']);
        Route::middleware('web')->group(base_path('routes/mail-center-confidential.php'));
        Route::middleware('web')->group(base_path('routes/mail-center.php'));
        Route::getRoutes()->refreshNameLookups();
        $owner = User::query()->findOrFail($this->ownerId());
        $owner->forceFill(['email_verified_at' => now()])->save();
        $draft = MailDraft::query()->forceCreate([
            'user_id' => $owner->id,
            'subject' => 'Private formatted content',
            'body' => '<p><strong>عنوان خاص</strong> <a href="https://external.example/link">visible text</a></p><img src="https://external.example/tracker" alt="caption"><script>unsafe script</script>',
            'body_format' => MailDraft::RICH_TEXT,
        ]);
        $origin = 'https://reader.example.test';
        $issue = $origin.route('admin.mail-center.confidential.store', $draft, false);
        $index = $origin.route('admin.mail-center.confidential.index', absolute: false);
        $options = ['minutes' => '43200', 'one_time' => true, 'start_on_open' => true];
        $password = '  private fixture password  ';
        $this->actingAs($owner)->post($issue, $options + ['confidential_password' => str_repeat('ض', 37)])
            ->assertSessionHasErrors('confidential_password')->assertSessionMissing('_old_input.confidential_password');
        $this->post($issue, $options + ['confidential_password' => $password])->assertRedirect($index);
        $link = $this->get($index)->inertiaProps('issued');
        $token = parse_url($link, PHP_URL_FRAGMENT);
        $stored = ConfidentialMessage::query()->sole()->payload;
        $this->assertNotSame($password, $stored['password_hash']);
        $this->assertStringNotContainsString($password, DB::table('mail_confidential_messages')->value('payload'));

        $reader = $origin.'/confidential/read';
        $this->get($reader)->assertOk()->assertDontSee($draft->subject);
        $this->post($reader, ['access_token' => $token])->assertNotFound()->assertDontSee($draft->subject);
        $this->post($reader, ['access_token' => $token, 'confidential_password' => trim($password)])
            ->assertNotFound()->assertDontSee($draft->subject)->assertDontSee($token);
        $this->assertDatabaseHas('mail_confidential_messages', ['open_count' => 0, 'expires_at' => null]);
        $this->post($reader, ['access_token' => $token, 'confidential_password' => $password])->assertOk()
            ->assertSee('<strong>عنوان خاص</strong>', false)->assertSee('visible text')->assertSee('caption')
            ->assertDontSee('external.example')->assertDontSee('unsafe script')
            ->assertDontSee($stored['password_hash'])->assertDontSee($password)->assertDontSee($token);
        $this->post($reader, ['access_token' => $token, 'confidential_password' => $password])->assertNotFound();
        $this->assertDatabaseHas('mail_confidential_messages', ['open_count' => 1]);
        $this->assertDatabaseCount('mail_deliveries', 0);
    }

    public function test_confidential_attachments_require_a_fresh_session_grant_and_respect_revocation(): void
    {
        $this->withoutVite();
        $messages = $this->messages();
        config(['app.url' => 'https://reader.example.test']);
        Route::middleware('web')->group(base_path('routes/mail-center-confidential.php'));
        Route::middleware('web')->group(base_path('routes/mail-center.php'));
        Route::getRoutes()->refreshNameLookups();
        $owner = User::query()->findOrFail($this->ownerId());
        $owner->forceFill(['email_verified_at' => now()])->save();
        $draft = MailDraft::query()->forceCreate(['user_id' => $owner->id, 'subject' => 'Encrypted attachment fixture']);
        $contents = "private fixture contents\n";
        $file = $draft->attachments()->create([
            'name' => 'fixture.txt', 'media_type' => 'text/plain', 'size' => strlen($contents), 'contents' => base64_encode($contents),
        ]);
        $origin = 'https://reader.example.test';
        $index = $origin.route('admin.mail-center.confidential.index', absolute: false);
        $this->actingAs($owner)->post($origin.route('admin.mail-center.confidential.store', $draft, false), [
            'minutes' => '30', 'one_time' => true, 'start_on_open' => false, 'confidential_password' => 'fixture-download-password',
        ])->assertRedirect($index);
        $token = parse_url($this->get($index)->inertiaProps('issued'), PHP_URL_FRAGMENT);
        $file->delete();
        $record = ConfidentialMessage::query()->sole();
        $this->assertStringNotContainsString('fixture.txt', $record->getRawOriginal('payload'));
        $this->assertStringNotContainsString(base64_encode($contents), $record->getRawOriginal('payload'));
        $download = $origin.'/confidential/attachment';
        $read = $origin.'/confidential/read';
        $this->post($download, ['reader_grant' => str_repeat('f', 48), 'attachment_index' => '0'])->assertNotFound();
        $this->get($read)->assertDontSee('fixture.txt');
        $this->post($read, ['access_token' => $token])->assertNotFound()->assertDontSee('fixture.txt');
        $response = $this->post($read, ['access_token' => $token, 'confidential_password' => 'fixture-download-password'])
            ->assertOk()->assertSee('fixture.txt')->assertDontSee($token)->assertDontSee(base64_encode($contents));
        $this->assertMatchesRegularExpression('/name="reader_grant" value="[a-f0-9]{48}"/', $response->getContent());
        preg_match('/name="reader_grant" value="([a-f0-9]{48})"/', $response->getContent(), $matches);
        $grant = ['reader_grant' => $matches[1], 'attachment_index' => '0'];
        $savedGrant = session('mail.confidential.attachment_grant');
        session()->forget('mail.confidential.attachment_grant');
        $this->post($download, $grant)->assertNotFound();
        $this->withSession(['mail.confidential.attachment_grant' => $savedGrant]);
        $this->post($download, ['attachment_index' => '1'] + $grant)->assertNotFound();
        $this->post($download, $grant)->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private')
            ->assertHeader('Content-Disposition', 'attachment; filename=fixture.txt')
            ->assertContent($contents);
        $this->travel(10)->minutes();
        $this->post($download, $grant)->assertNotFound();
        $this->travelBack();
        $this->post($download, $grant)->assertOk();
        $messages->revoke($owner->id, $record->id);
        $this->post($download, $grant)->assertNotFound();
        $events = DB::table('security_audit_events')->where('event', 'like', 'mail.confidential.%')->get(['event', 'metadata']);
        $this->assertEqualsCanonicalizing([
            'mail.confidential.issued', 'mail.confidential.opened',
            'mail.confidential.attachment_downloaded', 'mail.confidential.attachment_downloaded',
        ], $events->pluck('event')->all());
        foreach ($events as $event) {
            $this->assertSame(['message_id' => $record->id], json_decode($event->metadata, true));
        }
        $this->assertDatabaseHas('mail_confidential_messages', ['open_count' => 1]);
        $this->assertDatabaseCount('mail_deliveries', 0);
    }

    public function test_scheduled_notice_delivers_only_link_and_requires_recipient_and_one_time_code(): void
    {
        $this->withoutVite();
        $this->freezeTime();
        $messages = $this->messages();
        $origin = 'https://reader.example.test';
        config(['app.url' => $origin]);
        Route::middleware('web')->group(base_path('routes/mail-center-confidential.php'));
        Route::middleware('web')->group(base_path('routes/mail-center.php'));
        Route::getRoutes()->refreshNameLookups();
        $owner = User::query()->findOrFail($this->ownerId());
        $owner->forceFill(['email_verified_at' => now()])->save();
        $mailbox = MailAccount::query()->create([
            'user_id' => $owner->id, 'provider' => 'google',
            'remote_id_hash' => hash('sha256', 'confidential-fixture'),
            'address' => 'sender@example.test', 'credentials' => ['access_token' => 'fixture'],
            'access_expires_at' => now()->addHour(),
        ]);
        $draft = MailDraft::query()->forceCreate(['user_id' => $owner->id, 'subject' => 'Secret subject', 'body' => 'Secret body']);
        $issue = $origin.route('admin.mail-center.confidential.store', $draft, false);
        $index = $origin.route('admin.mail-center.confidential.index', absolute: false);
        $data = [
            'minutes' => 15, 'one_time' => false, 'start_on_open' => false, 'send_notice' => true,
            'notice_confirmed' => true, 'notice_mailbox' => $mailbox->id, 'notice_recipient' => 'reader@example.test',
            'notice_request' => (string) Str::uuid(), 'notice_at' => now()->addMinutes(5)->toAtomString(),
        ];
        $this->actingAs($owner)->postJson($issue, ['notice_confirmed' => false] + $data)->assertUnprocessable();
        $this->assertDatabaseCount('mail_deliveries', 0);
        $this->post($issue, $data)->assertRedirect($index);
        $page = $this->get($index)->assertInertia(fn (Assert $page) => $page->where('issued', null));
        $code = $page->inertiaProps('readerCode');
        $this->assertMatchesRegularExpression('/^[0-9]{8}$/D', $code);
        $this->post($issue, $data)->assertRedirect($index);
        $this->assertDatabaseCount('mail_deliveries', 1);
        $this->assertDatabaseCount('mail_drafts', 1);
        $record = ConfidentialMessage::query()->sole();
        $delivery = MailDelivery::query()->sole();
        $body = $delivery->message['body'];
        $this->assertSame(['reader@example.test'], $delivery->message['to']);
        $this->assertSame([], $delivery->message['attachments']);
        $this->assertStringNotContainsString('Secret body', $body);
        $this->assertStringNotContainsString($code, $body);
        $this->assertSame(1, $record->open_limit);
        $this->assertSame(1, preg_match('/#([a-f0-9]{64})/', $body, $matches));
        $token = $matches[1];
        Http::preventStrayRequests();
        Http::fake(['https://gmail.googleapis.com/gmail/v1/users/me/messages/send' => Http::response(['id' => 'notice-accepted'])]);
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertNothingSent();
        $this->travel(5)->minutes();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(1);
        $this->assertSame('accepted', $delivery->fresh()->state);
        $this->assertNull($messages->redeem($token));
        $this->assertNull($messages->redeem($token, readerCode: $code, recipient: 'another@example.test'));
        $this->assertNull($messages->redeem($token, readerCode: $code === '12345678' ? '87654321' : '12345678', recipient: 'reader@example.test'));
        $this->assertSame('Secret body', $messages->redeem($token, readerCode: $code, recipient: 'reader@example.test')['body']);
        $this->assertNull($messages->redeem($token, readerCode: $code, recipient: 'reader@example.test'));
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(1);
    }

    public function test_google_recipient_proof_is_bound_to_one_message_and_verified_address(): void
    {
        $messages = $this->messages();
        $origin = 'https://reader.example.test';
        config([
            'app.url' => $origin,
            'mail-center.recipient_google.client_id' => 'fixture-client',
            'mail-center.recipient_google.client_secret' => 'fixture-secret',
        ]);
        Route::middleware('web')->group(base_path('routes/mail-center-confidential.php'));
        Route::getRoutes()->refreshNameLookups();
        $owner = $this->ownerId();
        $link = $messages->create($owner, 'Secret subject', 'Secret body', 900, false, 1,
            recipient: 'readertest@gmail.com', googleRecipient: true);
        $other = $messages->create($owner, 'Other subject', 'Other body', 900, false, 1,
            recipient: 'readertest@gmail.com', googleRecipient: true);

        $path = $origin.'/confidential/identity';
        $read = $origin.'/confidential/read';
        $payload = ['access_token' => $link['token'], 'confidential_recipient' => 'readertest@gmail.com'];
        $this->post($read, $payload)->assertNotFound()->assertDontSee('Secret body');
        Http::preventStrayRequests();
        $email = 'wrong@gmail.com';
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['token_type' => 'Bearer', 'access_token' => 'fixture-access']),
            'https://openidconnect.googleapis.com/v1/userinfo' => function () use (&$email) {
                return Http::response(['email' => $email, 'email_verified' => true, 'sub' => 'fixture-subject']);
            },
        ]);
        $begin = function () use ($path, $payload): array {
            $page = $this->post($path, $payload)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertDontSee('Secret body');
            parse_str(parse_url($page->viewData('authorizationUrl'), PHP_URL_QUERY), $query);
            $this->assertSame('openid email', $query['scope']);
            $this->assertSame('S256', $query['code_challenge_method']);
            $this->assertStringNotContainsString($payload['access_token'], $page->viewData('authorizationUrl'));

            return $query;
        };
        $query = $begin();
        $this->get($path.'/callback?code=fixture-code&state=invalid')->assertNotFound();
        Http::assertNothingSent();
        $this->get($path.'/callback?code=fixture-code&state='.$query['state'])->assertNotFound();

        $query = $begin();
        $this->get($path.'/callback?code=fixture-code&state='.$query['state'])->assertNotFound();
        $this->assertSame(0, ConfidentialMessage::query()->findOrFail($link['id'])->open_count);

        $email = 'readertest@gmail.com';
        $query = $begin();
        $this->get($path.'/callback?code=fixture-code&state='.$query['state'])->assertRedirect($read.'#'.$link['token']);
        Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/token'
            && ($request['redirect_uri'] ?? '') === $origin.'/confidential/identity/callback'
            && hash_equals($query['code_challenge'], rtrim(strtr(base64_encode(hash('sha256', $request['code_verifier'], true)), '+/', '-_'), '=')));
        $this->get($path.'/callback?code=fixture-code&state='.$query['state'])->assertNotFound();
        $this->post($read, ['access_token' => $other['token']])->assertNotFound()->assertDontSee('Other body');
        $this->post($read, ['access_token' => $link['token']])->assertOk()->assertSee('Secret body');
        $this->post($read, $payload)->assertNotFound()->assertDontSee('Secret body');
    }

    public function test_custom_reader_domain_requires_owner_dns_proof_and_is_scoped_to_its_links(): void
    {
        $this->withoutVite();
        $messages = $this->messages();
        $this->artisan('migrate', ['--path' => 'app/MailCenter/Database/Migrations/2026_12_01_081000_create_confidential_reader_domains.php'])->assertSuccessful();
        $origin = 'https://reader.example.test';
        $host = 'private.example.test';
        config(['app.url' => $origin, 'mail-center.confidential_reader_hosts' => [$host]]);
        Route::middleware('web')->group(base_path('routes/mail-center-confidential.php'));
        Route::middleware('web')->group(base_path('routes/mail-center.php'));
        Route::getRoutes()->refreshNameLookups();

        $owner = User::query()->findOrFail($this->ownerId());
        $owner->forceFill(['email_verified_at' => now()])->save();
        $other = User::query()->findOrFail($this->ownerId());
        $other->forceFill(['email_verified_at' => now()])->save();
        $draft = MailDraft::query()->forceCreate(['user_id' => $owner->id, 'subject' => 'Private subject', 'body' => 'Scoped content']);
        $start = $origin.'/secure-control/mail-center/confidential/domains';
        $custom = 'https://'.$host.'/confidential/read';
        $issue = $origin.route('admin.mail-center.confidential.store', $draft, false);
        $data = ['minutes' => 15, 'start_on_open' => false, 'one_time' => true, 'reader_host' => $host];
        $this->get($custom)->assertNotFound();
        $this->actingAs($owner)->postJson($issue, $data)->assertUnprocessable();
        $this->withSession(['auth.password_confirmed_at' => time()]);
        $this->post($start, ['host' => 'foreign.example.test'])->assertNotFound();
        $this->post($start, ['host' => $host])->assertRedirect();
        $domain = DB::table('mail_confidential_domains')->sole();
        $verify = $start.'/'.$domain->id.'/verify';
        $this->actingAs($other)->post($verify)->assertNotFound();
        $this->post($start, ['host' => $host])->assertNotFound();
        $dns = $this->mock(DnsLookup::class);
        $dns->shouldReceive('records')->with('_nexvary-confidential.'.$host, DNS_TXT)->once()->andReturn([['txt' => 'wrong']]);
        $dns->shouldReceive('records')->with('_nexvary-confidential.'.$host, DNS_TXT)->once()
            ->andReturn([['txt' => 'nexvary-confidential='.$domain->challenge]]);
        $this->actingAs($owner)->post($verify)->assertSessionHasErrors('host');
        $this->get($custom)->assertNotFound();
        $this->post($verify)->assertRedirect();
        $this->get($custom)->assertOk();
        $this->get('https://'.$host.'/secure-control/mail-center')->assertNotFound();
        $this->get('https://'.$host.'/up')->assertNotFound();
        $this->post($issue, $data)->assertRedirect();
        $record = ConfidentialMessage::query()->sole();
        $this->assertSame($host, $record->payload['reader_host']);

        $payload = ['access_token' => $messages->create($owner->id, 'Bound subject', 'Bound content', 900, true, 1, readerHost: $host)['token']];
        $this->post($origin.'/confidential/read', $payload)->assertNotFound();
        $this->post($custom, $payload)->assertOk()->assertSee('Bound content');
        $this->post($custom, $payload)->assertNotFound();
        $this->delete($start.'/'.$domain->id)->assertRedirect();
        $this->get($custom)->assertNotFound();
    }

    public function test_retention_only_deletes_closed_messages_and_is_opt_in(): void
    {
        $this->freezeTime();
        $messages = $this->messages();
        $retention = app(ConfidentialRetention::class);
        $owner = $this->ownerId();
        $other = $this->ownerId();
        $expired = $messages->create($owner, 'Expired', 'Body', 60, false, null);
        $revoked = $messages->create($owner, 'Revoked', 'Body', 60 * 60 * 24 * 29, false, null);
        $outside = $messages->create($other, 'Other owner', 'Body', 60, false, null);
        $active = $messages->create($owner, 'Active', 'Body', 60 * 60 * 24 * 29, false, null);
        $messages->revoke($owner, $revoked['id']);
        $this->assertFalse($retention->delete($other, $revoked['id']));
        $this->assertFalse($retention->delete($owner, $active['id']));
        $this->travel(8)->days();
        $this->assertSame(0, $retention->prune());
        $retention->configure($owner, 7);
        $this->assertSame(2, $retention->prune());
        $this->assertDatabaseMissing('mail_confidential_messages', ['id' => $expired['id']]);
        $this->assertDatabaseHas('mail_confidential_messages', ['id' => $active['id']]);
        $this->assertDatabaseHas('mail_confidential_messages', ['id' => $outside['id']]);
    }

    private function ownerId(): int
    {
        return User::query()->create([
            'name' => 'Confidential fixture',
            'email' => bin2hex(random_bytes(8)).'@example.test',
            'password' => 'confidential-fixture-password',
            'role' => 'owner',
            'is_admin' => true,
        ])->id;
    }

    private function messages(): ConfidentialMessages
    {
        config(['nexvary.edition' => 'mail-center', 'mail-center.confidential' => true]);

        $this->artisan('migrate', ['--path' => ['app/MailCenter/Database/Migrations/2026_11_30_101900_create_mail_confidential_messages_table.php',
            'app/MailCenter/Database/Migrations/2026_12_01_070000_add_confidential_notice_controls.php']])
            ->assertSuccessful();

        return app(ConfidentialMessages::class);
    }
}
