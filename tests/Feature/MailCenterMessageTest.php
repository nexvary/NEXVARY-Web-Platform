<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MailAccount;
use App\Models\MailDraft;
use App\Models\MailIdentity;
use App\Models\MailMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MailCenterMessageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
    }

    public function test_owner_reads_plain_text_and_raw_gmail_headers_without_loading_remote_content(): void
    {
        [$owner, $message] = $this->fixture('gmail-a', 'google');
        [$other] = $this->fixture('gmail-b', 'google');
        $endpoint = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/gmail-a';
        Http::fake([
            $endpoint.'?*' => Http::response(['payload' => [
                'mimeType' => 'multipart/alternative',
                'headers' => [
                    ['name' => 'Authentication-Results', 'value' => 'mx.example.test; dkim=pass'],
                    ['name' => 'Received', 'value' => 'by relay.example.test'],
                    ['name' => 'received', 'value' => 'by gateway.example.test'],
                    ['name' => 'X-Test:invalid', 'value' => 'invalid name'],
                ],
                'parts' => [
                    ['mimeType' => 'text/html', 'body' => ['data' => base64_encode('<img src="https://example.test/pixel">')]],
                    ['mimeType' => 'text/plain', 'body' => ['data' => base64_encode("Body\ncontains plain text.")]],
                ],
            ]]),
        ]);
        $url = route('admin.mail-center.inbox.message', $message);
        $this->actingAs($other)->get($url)->assertNotFound();
        Http::assertNothingSent();

        $response = $this->actingAs($owner)->get($url)->assertInertia(fn (Assert $page) => $page->component('admin/mail-center/message')
            ->where('message.body', "Body\ncontains plain text.")
            ->has('message.headers', 3)->where('message.headers.0.name', 'Authentication-Results')
            ->where('message.headerExposure', null)
            ->where('message.providerAvailable', true))
            ->assertDontSee('example.test/pixel')
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString("img-src 'self' data:;", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        Http::assertSentCount(1);
        config(['nexvary.edition' => 'mail-center', 'mail-center.privacy_inspector' => true]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('message.headerExposure.routing', ['Received'])
            ->where('message.headerExposure.authentication', ['Authentication-Results'])
            ->where('message.headerExposure.relayCount', 2));
        config(['mail-center.privacy_inspector' => false]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->has('message.headers', 3)->where('message.headerExposure', null));
    }

    public function test_graph_converts_html_to_text_and_falls_back_after_provider_failure(): void
    {
        [$owner, $message] = $this->fixture('graph/id+1', 'microsoft');
        $endpoint = 'https://graph.microsoft.com/v1.0/me/messages/graph%2Fid%2B1';
        Http::fake([
            $endpoint.'?*' => Http::sequence()->push([
                'body' => ['contentType' => 'html', 'content' => '<p>رسالة &amp; response</p><iframe src="https://example.test/external">Ignored frame</iframe><script>Discarded</script>'],
                'internetMessageHeaders' => [['name' => 'Return-Path', 'value' => '<return@example.test>']],
            ])->push([], 403),
        ]);
        $url = route('admin.mail-center.inbox.message', $message);
        $this->actingAs($owner)->get($url)
            ->assertInertia(fn (Assert $page) => $page
                ->where('message.body', 'رسالة & response')
                ->where('message.snippet', 'Saved summary')
                ->where('message.headers.0.name', 'Return-Path'))
            ->assertDontSee('example.test/external')->assertDontSee('Discarded');
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Prefer', 'outlook.body-content-type="text", IdType="ImmutableId"'));
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('message.providerAvailable', false)
            ->where('message.snippet', 'Saved summary')
            ->has('message.headers', 0));
    }

    public function test_gmail_uses_html_text_when_the_only_plain_part_is_an_attachment(): void
    {
        [$owner, $message] = $this->fixture('gmail-html', 'google');
        Http::fake([
            'https://gmail.googleapis.com/gmail/v1/users/me/messages/gmail-html?*' => Http::response(['payload' => [
                'mimeType' => 'multipart/mixed',
                'parts' => [
                    ['mimeType' => 'text/plain', 'filename' => 'notes.txt', 'body' => ['data' => base64_encode('Attached contents')]],
                    ['mimeType' => 'text/html', 'body' => ['data' => base64_encode('<h1>Welcome</h1><img src="https://example.test/pixel">')]],
                ],
            ]]),
        ]);

        $this->actingAs($owner)->get(route('admin.mail-center.inbox.message', $message))
            ->assertInertia(fn (Assert $page) => $page->where('message.body', 'Welcome'))
            ->assertDontSee('example.test/pixel')
            ->assertDontSee('Attached contents');
        Http::assertSentCount(1);
    }

    public function test_inbound_gmail_download_is_owner_scoped_and_never_embeds_attachment_bytes(): void
    {
        [$owner, $message] = $this->fixture('gmail-file', 'google');
        [$other] = $this->fixture('different-user', 'google');
        $base = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/gmail-file';
        $contents = 'File contents are not page props.';
        $thumbnail = ['mimeType' => 'image/png', 'filename' => 'pixel.png', 'body' => ['attachmentId' => 'inline-id', 'size' => 4],
            'headers' => [['name' => 'Content-ID', 'value' => '<fixture>']]];
        Http::fake([
            $base.'?*' => Http::response(['payload' => ['mimeType' => 'multipart/mixed', 'parts' => [
                $thumbnail,
                ['mimeType' => 'text/plain', 'filename' => 'notes.txt', 'body' => ['attachmentId' => 'file-id', 'size' => strlen($contents)]],
            ]]]),
            $base.'/attachments/file-id' => Http::response(['data' => rtrim(strtr(base64_encode($contents), '+/', '-_'), '=')]),
        ]);
        $url = route('admin.mail-center.inbox.attachment', ['message' => $message, 'key' => hash('sha256', 'file-id')]);
        $this->actingAs($other)->get($url)->assertNotFound();
        Http::assertNothingSent();

        $pageUrl = route('admin.mail-center.inbox.message', $message);
        $this->actingAs($owner)->get($pageUrl)->assertInertia(fn (Assert $page) => $page
            ->has('message.attachments', 1)->where('message.attachments.0.name', 'notes.txt'))
            ->assertDontSee($contents)->assertDontSee('pixel.png');
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/octet-stream')
            ->assertHeader('Content-Disposition', 'attachment; filename=notes.txt')
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertContent($contents);
        Http::assertSentCount(3);
    }

    public function test_graph_download_ignores_reference_attachments_and_rejects_disallowed_detected_types(): void
    {
        [$owner, $message] = $this->fixture('graph-file', 'microsoft');
        $base = 'https://graph.microsoft.com/v1.0/me/messages/graph-file';
        $payload = '<html><body>HTML file content.</body></html>';
        $notes = 'Graph file contents.';
        Http::fake([
            $base.'?*' => Http::response(['body' => ['contentType' => 'text', 'content' => 'Message body'], 'hasAttachments' => true]),
            $base.'/attachments?*' => Http::response(['value' => [
                ['@odata.type' => '#microsoft.graph.referenceAttachment', 'id' => 'remote', 'name' => 'link.pdf', 'size' => 40, 'isInline' => false],
                ['@odata.type' => '#microsoft.graph.fileAttachment', 'id' => 'html', 'name' => 'report.pdf', 'size' => strlen($payload), 'isInline' => false],
                ['@odata.type' => '#microsoft.graph.fileAttachment', 'id' => 'notes', 'name' => 'notes.pdf', 'size' => strlen($notes), 'isInline' => false],
            ]]),
            $base.'/attachments/notes/$value' => Http::response($notes),
            $base.'/attachments/html/$value' => Http::response($payload),
        ]);
        $this->actingAs($owner)->get(route('admin.mail-center.inbox.message', $message))->assertInertia(fn (Assert $page) => $page
            ->has('message.attachments', 2)->where('message.attachments.0.name', 'report.pdf'));
        $this->get(route('admin.mail-center.inbox.attachment', ['message' => $message, 'key' => hash('sha256', 'remote')]))->assertNotFound();
        Http::assertSentCount(3);
        $this->get(route('admin.mail-center.inbox.attachment', ['message' => $message, 'key' => hash('sha256', 'html')]))
            ->assertNotFound()->assertDontSee('HTML file content.');
        Http::assertSentCount(5);
        $this->get(route('admin.mail-center.inbox.attachment', ['message' => $message, 'key' => hash('sha256', 'notes')]))
            ->assertOk()->assertHeader('Content-Disposition', 'attachment; filename=notes.txt')->assertContent($notes);
        Http::assertSentCount(7);
    }

    public function test_related_messages_are_scoped_to_the_open_message_mailbox(): void
    {
        [$owner, $message] = $this->fixture('thread-head', 'google');
        [$other, $otherMessage] = $this->fixture('other-owner', 'google');
        $thread = hash('sha256', 'provider-conversation');
        $message->update(['remote_id' => null, 'thread_key' => $thread]);
        $otherMessage->update(['thread_key' => $thread, 'subject' => 'Other owner secret']);
        $related = MailMessage::query()->create([
            'mail_account_id' => $message->mail_account_id,
            'remote_id_hash' => hash('sha256', 'thread-reply'),
            'sender' => 'reply@example.test', 'subject' => 'Related reply', 'snippet' => '',
            'received_at' => now()->subMinute(), 'unread' => false, 'thread_key' => $thread,
        ]);
        MailMessage::query()->create([
            'mail_account_id' => $message->mail_account_id,
            'remote_id_hash' => hash('sha256', 'similar-subject'),
            'sender' => $message->sender, 'subject' => $message->subject, 'snippet' => '',
            'received_at' => now(), 'unread' => true,
        ]);
        $secondAccount = MailAccount::query()->create([
            'user_id' => $owner->id, 'provider' => 'google', 'remote_id_hash' => hash('sha256', 'second-mailbox'),
            'address' => 'another@example.test', 'credentials' => [],
        ]);
        MailMessage::query()->create([
            'mail_account_id' => $secondAccount->id, 'remote_id_hash' => hash('sha256', 'other-mailbox'),
            'sender' => 'second@example.test', 'subject' => 'Other mailbox secret', 'snippet' => '',
            'received_at' => now(), 'unread' => false, 'thread_key' => $thread,
        ]);

        $url = route('admin.mail-center.inbox.message', $message);
        $this->actingAs($other)->get($url)->assertNotFound();
        $this->actingAs($owner)->get($url)->assertInertia(fn (Assert $page) => $page
            ->has('conversation', 1)->where('conversation.0.id', $related->id)
            ->where('conversation.0.subject', 'Related reply')
            ->missing('conversation.0.thread_key'))
            ->assertDontSee('Other owner secret')->assertDontSee('Other mailbox secret')->assertDontSee($thread);
        Http::assertNothingSent();
    }

    public function test_reply_all_prefills_public_recipients_and_dispatches_into_the_authorized_gmail_thread(): void
    {
        [$owner, $message] = $this->fixture('reply-all', 'google');
        [$other] = $this->fixture('foreign', 'google');
        $identity = $this->identity($message);
        MailAccount::query()->create([
            'user_id' => $owner->id, 'provider' => 'google', 'address' => 'second-owned@example.test',
            'remote_id_hash' => hash('sha256', 'other-owned-address'), 'credentials' => [],
        ]);
        $reader = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/reply-all';
        $send = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send';
        Http::fake([
            $reader.'?*' => Http::response([
                'threadId' => 'fixturethread',
                'payload' => ['mimeType' => 'text/plain', 'body' => ['data' => base64_encode("Original\r\nSecond line")], 'headers' => [
                    ['name' => 'From', 'value' => 'sender@example.test'],
                    ['name' => 'Reply-To', 'value' => '"Last, First" <replies@example.test>'],
                    ['name' => 'To', 'value' => strtoupper($owner->email).', second-owned@example.test, reviewer@example.test'],
                    ['name' => 'Cc', 'value' => "Reviewer <REVIEWER@example.test>,\r\n\tcopy@example.test"],
                    ['name' => 'Bcc', 'value' => 'blind@example.test'],
                    ['name' => 'Message-ID', 'value' => '<parent@conversation.test>'],
                    ['name' => 'References', 'value' => '<root@conversation.test> <parent@conversation.test>'],
                ]],
            ]),
            $send => Http::response(['id' => 'sent']),
        ]);
        $url = route('admin.mail-center.inbox.compose', [$message, 'reply-all']);
        $this->actingAs($other)->post($url)->assertNotFound();
        Http::assertNothingSent();
        $this->actingAs($owner)->get(route('admin.mail-center.inbox.message', $message))
            ->assertInertia(fn (Assert $page) => $page->where('composeActions.reply-all', route('admin.mail-center.inbox.compose', [$message, 'reply-all'], false)));
        $this->post($url)->assertRedirect();
        $draft = MailDraft::query()->sole();
        $this->assertSame('Re: Read message', $draft->subject);
        $this->assertSame("\n\n> Original\n> Second line", $draft->body);
        $this->assertSame(['replies@example.test', 'reviewer@example.test'], $draft->recipients);
        $this->assertSame(['cc' => ['copy@example.test'], 'bcc' => []], $draft->recipient_groups);
        $this->assertStringNotContainsString('fixturethread', DB::table('mail_drafts')->value('reply_context'));
        $this->assertDatabaseCount('mail_deliveries', 0);
        $this->confirm($draft, $identity);
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSent(function (Request $request) use ($send): bool {
            if ($request->url() !== $send) {
                return false;
            }
            $mime = base64_decode(strtr($request['raw'], '-_', '+/'), true);
            $this->assertSame('fixturethread', $request['threadId']);
            $this->assertStringContainsString('In-Reply-To: <parent@conversation.test>', $mime);
            $this->assertStringContainsString('References: <root@conversation.test> <parent@conversation.test>', $mime);
            $this->assertStringNotContainsString('blind@example.test', $mime);

            return true;
        });
    }

    public function test_graph_reply_uses_mime_references_and_forward_only_copies_opted_in_validated_files(): void
    {
        [$owner, $message] = $this->fixture('reply-forward', 'microsoft');
        $identity = $this->identity($message);
        $base = 'https://graph.microsoft.com/v1.0/me/messages/reply-forward';
        $send = 'https://graph.microsoft.com/v1.0/me/sendMail';
        $notes = 'This is a forwardable text file.';
        Http::fake([
            $base.'?*' => Http::response([
                'body' => ['contentType' => 'html', 'content' => '<p>Forwarded plaintext</p><img src="https://example.test/pixel">'],
                'hasAttachments' => true,
                'internetMessageHeaders' => [
                    ['name' => 'From', 'value' => 'reply-sender@example.test'],
                    ['name' => 'Message-ID', 'value' => '<graph-parent@conversation.test>'],
                ],
            ]),
            $base.'/attachments?*' => Http::response(['value' => [
                ['@odata.type' => '#microsoft.graph.fileAttachment', 'id' => 'notes', 'name' => 'notes.txt', 'size' => strlen($notes), 'isInline' => false],
            ]]),
            $base.'/attachments/notes/$value' => Http::sequence()->push($notes)->push(str_repeat('x', strlen($notes) + 1)),
            $send => Http::response(status: 202),
        ]);
        $this->actingAs($owner)->post(route('admin.mail-center.inbox.compose', [$message, 'reply']))->assertRedirect();
        $draft = MailDraft::query()->sole();
        $this->assertSame(['reply-sender@example.test'], $draft->recipients);
        $this->confirm($draft, $identity);
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSent(function (Request $request) use ($send): bool {
            if ($request->url() !== $send) {
                return false;
            }
            $this->assertTrue($request->hasHeader('Content-Type', 'text/plain'));
            $mime = base64_decode($request->body(), true);
            $this->assertStringContainsString('In-Reply-To: <graph-parent@conversation.test>', $mime);
            $this->assertStringContainsString('References: <graph-parent@conversation.test>', $mime);

            return true;
        });

        $forward = route('admin.mail-center.inbox.compose', [$message, 'forward']);
        $this->post($forward)->assertRedirect();
        $textOnly = MailDraft::query()->latest('id')->firstOrFail();
        $this->assertSame('Fwd: Read message', $textOnly->subject);
        $this->assertSame([], $textOnly->recipients);
        $this->assertNull($textOnly->reply_context);
        $this->assertStringContainsString('Forwarded plaintext', $textOnly->body);
        $this->assertStringNotContainsString('example.test/pixel', $textOnly->body);
        $this->assertSame(0, $textOnly->attachments()->count());
        $this->postJson($forward, ['attachment_keys' => [hash('sha256', 'not-listed')]])->assertUnprocessable()->assertJsonValidationErrors('compose');
        $this->post($forward, ['attachment_keys' => [hash('sha256', 'notes')]])->assertRedirect();
        $withFile = MailDraft::query()->latest('id')->firstOrFail()->attachments()->sole();
        $this->assertSame($notes, base64_decode($withFile->contents, true));
        $this->assertSame('text/plain', $withFile->media_type);
        $this->assertStringNotContainsString($withFile->contents, DB::table('mail_attachments')->value('contents'));
        $this->postJson($forward, ['attachment_keys' => [hash('sha256', 'notes')]])->assertUnprocessable()->assertJsonValidationErrors('compose');
        $this->assertDatabaseCount('mail_drafts', 3);
        $this->assertDatabaseCount('mail_deliveries', 1);
    }

    public function test_ambiguous_recipient_headers_are_rejected_and_cached_reply_requires_a_safe_sender(): void
    {
        [$owner, $message] = $this->fixture('ambiguous', 'google');
        $endpoint = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/ambiguous';
        Http::fake([
            $endpoint.'?*' => Http::response(['payload' => ['headers' => [
                ['name' => 'Reply-To', 'value' => 'valid@example.test'],
                ['name' => 'Reply-To', 'value' => 'another@example.test'],
            ]]]),
        ]);
        $reply = route('admin.mail-center.inbox.compose', [$message, 'reply']);
        $this->actingAs($owner)->postJson($reply)->assertUnprocessable()->assertJsonValidationErrors('compose');
        $this->assertDatabaseCount('mail_drafts', 0);

        $message->update(['remote_id' => null, 'sender' => "sender@example.test\r\nBcc: unsafe@example.test"]);
        $this->postJson($reply)->assertUnprocessable();
        $this->assertDatabaseCount('mail_drafts', 0);
        $message->update(['sender' => 'cached@example.test']);
        $this->post($reply)->assertRedirect();
        $draft = MailDraft::query()->sole();
        $this->assertSame(['cached@example.test'], $draft->recipients);
        $this->assertNull($draft->body);
        $this->assertNull($draft->reply_context);
        Http::assertSentCount(1);
    }

    private function identity(MailMessage $message): MailIdentity
    {
        return MailIdentity::query()->create([
            'mail_account_id' => $message->mail_account_id, 'label' => 'Correspondence', 'locale' => 'en', 'active' => true,
        ]);
    }

    private function confirm(MailDraft $draft, MailIdentity $identity): void
    {
        $preview = $this->get(route('admin.mail-center.privacy', ['draft' => $draft, 'identity' => $identity->id]));
        $preview->assertInertia(fn (Assert $page) => $page->where('preview.threadedReply', true));
        $this->post(route('admin.mail-center.outbox.queue', $draft), [
            'identity' => $identity->id, 'confirm_delivery' => true,
            'delivery_token' => $preview->inertiaProps('deliveryToken'),
        ])->assertSessionHasNoErrors();
    }

    private function fixture(string $remoteId, string $provider): array
    {
        $owner = User::query()->create([
            'name' => 'Message fixture',
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => 'mail-message-fixture-password',
            'role' => 'owner',
            'is_admin' => true,
        ]);
        $mailbox = MailAccount::query()->create([
            'user_id' => $owner->id,
            'provider' => $provider,
            'address' => $owner->email,
            'remote_id_hash' => hash('sha256', $owner->email),
            'credentials' => ['access_token' => 'fixture-oauth'],
            'access_expires_at' => now()->addHour(),
        ]);
        $message = MailMessage::query()->create([
            'mail_account_id' => $mailbox->id,
            'remote_id_hash' => hash('sha256', $remoteId),
            'remote_id' => $remoteId,
            'sender' => 'sender@example.test',
            'subject' => 'Read message',
            'snippet' => 'Saved summary',
            'received_at' => now(),
            'unread' => false,
        ]);

        return [$owner, $message];
    }
}
