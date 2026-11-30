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
use Tests\TestCase;

final class MailCenterInboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
    }

    public function test_gmail_summary_is_deduplicated_encrypted_and_scoped_to_its_owner(): void
    {
        $fixture = 'https://gmail.googleapis.com/gmail/v1/users/me/messages';
        Http::fake([
            $fixture.'/abc*' => Http::response([
                'internalDate' => '1780000000000',
                'labelIds' => ['INBOX', 'UNREAD'],
                'snippet' => 'Mail body summary',
                'payload' => ['headers' => [
                    ['name' => 'From', 'value' => 'sender@example.test'],
                    ['name' => 'Subject', 'value' => 'Private subject'],
                ]],
            ]),
            $fixture.'?*' => Http::response(['messages' => [['id' => 'abc'], ['id' => '../bad']]]),
        ]);
        $owner = $this->owner('one');
        $mailbox = $this->account($owner, 'google');
        $sync = route('admin.mail-center.inbox.sync', $mailbox);
        $inbox = route('admin.mail-center.inbox.index', ['account' => $mailbox->id]);

        $this->actingAs($this->owner('two'))->postJson($sync)->assertNotFound();
        Http::assertNothingSent();
        $this->actingAs($owner)->post($sync)->assertRedirect($inbox)->assertSessionHas('mail.inbox.result', 'succeeded');
        $this->post($sync)->assertRedirect($inbox);
        Http::assertSentCount(4);

        $message = MailMessage::query()->sole();
        $this->assertTrue($message->unread);
        $this->assertSame('Private subject', $message->subject);
        $this->assertStringNotContainsString('Mail body summary', DB::table('mail_messages')->value('snippet'));
        $this->get($inbox)->assertInertia(fn (Assert $page) => $page
            ->component('admin/mail-center/inbox')
            ->where('messages.data.0.sender', 'sender@example.test')
            ->where('messages.data.0.subject', 'Private subject')
            ->missing('messages.data.0.remote_id_hash'));
        $this->actingAs($this->owner('three'))->get($inbox)->assertNotFound();
        $this->get(route('admin.mail-center.inbox.index'))
            ->assertInertia(fn (Assert $page) => $page->has('messages.data', 0));
    }

    public function test_graph_reads_inbox_using_immutable_ids_and_expired_access_does_not_send_requests(): void
    {
        Http::fake([
            'https://graph.microsoft.com/v1.0/me/mailFolders/inbox/messages*' => Http::response(['@odata.deltaLink' => 'https://graph.microsoft.com/v1.0/me/mailFolders/inbox/messages/delta?$deltatoken=sample', 'value' => [[
                'id' => 'graph-a1',
                'receivedDateTime' => '2026-11-28T12:00:00Z',
                'from' => ['emailAddress' => ['address' => 'graph-sender@example.test']],
                'subject' => 'Graph subject',
                'bodyPreview' => '<img src="https://example.test/pixel">',
                'isRead' => true,
            ]]]),
        ]);
        $owner = $this->owner('one');
        $mailbox = $this->account($owner, 'microsoft');
        $sync = route('admin.mail-center.inbox.sync', $mailbox);
        $this->actingAs($owner)->post($sync)->assertSessionHas('mail.inbox.result', 'succeeded');
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Prefer', 'IdType="ImmutableId", odata.maxpagesize=25'));
        $this->assertFalse(MailMessage::query()->sole()->unread);

        $successfulSync = $mailbox->refresh()->last_synced_at->toIso8601String();
        $this->get(route('admin.mail-center.accounts.index'))->assertInertia(fn (Assert $page) => $page
            ->where('accounts.0.lastSyncedAt', $successfulSync)->where('accounts.0.syncFailed', false));

        $mailbox->update(['access_expires_at' => now()->subSecond()]);
        $this->post($sync)->assertSessionHas('mail.inbox.result', 'failed');
        $this->get(route('admin.mail-center.accounts.index'))->assertInertia(fn (Assert $page) => $page
            ->where('accounts.0.lastSyncedAt', $successfulSync)->where('accounts.0.syncFailed', true)
            ->missing('accounts.0.credentials'));
        Http::assertSentCount(1);
    }

    public function test_graph_delta_resumes_pages_applies_deletions_and_recovers_an_expired_cursor(): void
    {
        $base = 'https://graph.microsoft.com/v1.0/me/mailFolders/inbox/messages/delta';
        $canonical = "https://graph.microsoft.com/v1.0/me/mailFolders('folder=')/messages/delta";
        $next = $canonical.'?$skiptoken=page-2';
        $delta = $canonical.'?$deltatoken=resume';
        $expired = $canonical.'?$deltatoken=expired';
        $newCursor = $canonical.'?$deltatoken=restarted';
        $item = static fn (string $id, bool $read = false) => [
            'id' => $id, 'subject' => $id, 'isRead' => $read, 'receivedDateTime' => '2026-11-28T12:00:00Z',
        ];
        Http::fake([
            $next => Http::response(['@odata.deltaLink' => $delta, 'value' => [
                ['id' => 'initial', '@removed' => ['reason' => 'deleted']], $item('page-two'),
            ]]),
            $delta => Http::response(['@odata.deltaLink' => $expired, 'value' => [['id' => 'page-two', 'isRead' => true]]]),
            'https://graph.microsoft.com/v1.0/me/messages/page-two?*' => Http::response($item('page-two', true)),
            $expired => Http::response([], 410),
            $base.'?*' => Http::sequence()
                ->push(['@odata.nextLink' => $next, 'value' => [$item('initial')]])
                ->push(['@odata.deltaLink' => $newCursor, 'value' => [$item('fresh')]]),
        ]);

        $owner = $this->owner('delta');
        $mailbox = $this->account($owner, 'microsoft');
        $sync = route('admin.mail-center.inbox.sync', $mailbox);
        $this->actingAs($owner)->post($sync)->assertSessionHas('mail.inbox.result', 'more');
        $this->assertSame($next, $mailbox->fresh()->graph_inbox_cursor);
        $this->assertStringNotContainsString('page-2', DB::table('mail_accounts')->value('graph_inbox_cursor'));
        $this->post($sync)->assertSessionHas('mail.inbox.result', 'succeeded');
        $this->assertSame('page-two', MailMessage::query()->sole()->remote_id);
        $this->assertSame($delta, $mailbox->fresh()->graph_inbox_cursor);
        $this->post($sync)->assertSessionHas('mail.inbox.result', 'succeeded');
        $this->assertFalse(MailMessage::query()->sole()->unread);
        $this->post($sync)->assertSessionHas('mail.inbox.result', 'succeeded');
        $this->assertSame('fresh', MailMessage::query()->sole()->remote_id);
        $this->assertSame($newCursor, $mailbox->fresh()->graph_inbox_cursor);
        Http::assertSentCount(6);
    }

    public function test_graph_rejects_non_graph_continuations_without_saving_partial_results(): void
    {
        $owner = $this->owner('invalid-cursor');
        $mailbox = $this->account($owner, 'microsoft');
        Http::fake([
            'https://graph.microsoft.com/v1.0/me/mailFolders/inbox/messages/delta?*' => Http::response([
                '@odata.nextLink' => 'https://example.test/mail?token=fixture',
                'value' => [['id' => 'discarded', 'isRead' => false, 'receivedDateTime' => '2026-11-28T12:00:00Z']],
            ]),
        ]);
        $this->actingAs($owner)->post(route('admin.mail-center.inbox.sync', $mailbox))->assertSessionHas('mail.inbox.result', 'failed');
        $this->assertDatabaseCount('mail_messages', 0);
        $this->assertNull($mailbox->fresh()->graph_inbox_cursor);
        Http::assertSentCount(1);
    }

    public function test_expired_oauth_access_refreshes_before_syncing_and_preserves_a_non_rotated_refresh_token(): void
    {
        config(['mail-center.oauth.google' => ['client_id' => 'fixture-client', 'client_secret' => 'fixture-client-secret']]);
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'token_type' => 'Bearer',
                'access_token' => 'new-fixture-access',
                'expires_in' => 3600,
            ]),
            'https://gmail.googleapis.com/gmail/v1/users/me/messages?*' => Http::response([]),
        ]);
        $owner = $this->owner('one');
        $mailbox = $this->account($owner, 'google');
        $mailbox->update([
            'credentials' => ['access_token' => 'expired-fixture-access', 'refresh_token' => 'fixture-refresh'],
            'access_expires_at' => now()->subSecond(),
        ]);
        $sync = route('admin.mail-center.inbox.sync', $mailbox);
        $this->actingAs($owner)->post($sync)->assertSessionHas('mail.inbox.result', 'succeeded');
        $this->post($sync)->assertSessionHas('mail.inbox.result', 'succeeded');

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['grant_type'] === 'refresh_token' && $request['refresh_token'] === 'fixture-refresh');
        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://gmail.googleapis.com/')
            && $request->hasHeader('Authorization', 'Bearer new-fixture-access'));
        Http::assertSentCount(3);
        $this->assertSame('fixture-refresh', $mailbox->refresh()->credentials['refresh_token']);
        $this->assertStringNotContainsString('new-fixture-access', DB::table('mail_accounts')->value('credentials'));
    }

    private function owner(string $name): User
    {
        return User::query()->create([
            'name' => 'Inbox fixture',
            'email' => $name.'-inbox@example.test',
            'email_verified_at' => now(),
            'password' => 'disposable-inbox-password',
            'role' => 'owner',
            'is_admin' => true,
        ]);
    }

    private function account(User $user, string $provider): MailAccount
    {
        return MailAccount::query()->create([
            'user_id' => $user->id,
            'provider' => $provider,
            'remote_id_hash' => hash('sha256', 'inbox-fixture'),
            'address' => 'inbox@example.test',
            'credentials' => ['access_token' => 'fixture-oauth'],
            'access_expires_at' => now()->addHour(),
        ]);
    }
}
