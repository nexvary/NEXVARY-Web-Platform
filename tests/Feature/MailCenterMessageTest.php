<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MailAccount;
use App\Models\MailMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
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

        $this->actingAs($owner)->get($url)->assertInertia(fn (Assert $page) => $page->component('admin/mail-center/message')
            ->where('message.body', "Body\ncontains plain text.")
            ->where('message.headers', [['name' => 'Authentication-Results', 'value' => 'mx.example.test; dkim=pass']])
            ->where('message.providerAvailable', true))
            ->assertDontSee('example.test/pixel');
        Http::assertSentCount(1);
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
