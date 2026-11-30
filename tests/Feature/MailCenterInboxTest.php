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
            'https://gmail.googleapis.com/gmail/v1/users/me/profile?*' => Http::response(['historyId' => '100']),
            'https://gmail.googleapis.com/gmail/v1/users/me/history?*' => Http::response(['historyId' => '101']),
            $fixture.'/abc*' => Http::response([
                'internalDate' => '1780000000000',
                'threadId' => 'gmail-private-thread',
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
        $this->assertSame(hash('sha256', 'gmail-private-thread'), $message->thread_key);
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

    public function test_gmail_history_persists_pending_ids_and_resumes_the_next_page(): void
    {
        $base = 'https://gmail.googleapis.com/gmail/v1/users/me';
        $details = fn (array $labels): array => ['internalDate' => '1780000000000', 'labelIds' => $labels];
        $changes = array_map(fn (string $id): array => ['message' => ['id' => $id]], ['old', 'new-a', 'new-b', 'new-c', 'new-d', 'new-e']);
        Http::fake([
            $base.'/profile?*' => Http::response(['historyId' => '100']),
            $base.'/messages?*' => Http::response(['messages' => [['id' => 'old']]]),
            $base.'/messages/old?*' => Http::sequence()->push($details(['INBOX', 'UNREAD']))->push([], 404),
            $base.'/messages/new-*' => Http::response($details(['INBOX'])),
            $base.'/history?*' => Http::sequence()
                ->push(['historyId' => '199', 'nextPageToken' => 'next-page', 'history' => [['messagesAdded' => $changes]]])
                ->push(['historyId' => '200', 'history' => [
                    ['labelsRemoved' => [['message' => ['id' => 'new-e']]]],
                ]]),
        ]);

        $mailbox = $this->account($this->owner('gmail-history'), 'google');
        $sync = route('admin.mail-center.inbox.sync', $mailbox);
        $this->actingAs(User::query()->findOrFail($mailbox->user_id))->post($sync)->assertSessionHas('mail.inbox.result', 'succeeded');
        $this->assertSame('100', $mailbox->fresh()->gmail_inbox_cursor['start']);
        $this->post($sync)->assertSessionHas('mail.inbox.result', 'more');
        $this->assertSame(['new-e'], $mailbox->fresh()->gmail_inbox_cursor['pending']);
        $this->assertStringNotContainsString('new-e', DB::table('mail_accounts')->value('gmail_inbox_cursor'));
        $this->assertDatabaseCount('mail_messages', 4);
        $this->post($sync)->assertSessionHas('mail.inbox.result', 'more');
        Http::assertSentCount(10);
        $this->post($sync)->assertSessionHas('mail.inbox.result', 'succeeded');
        $this->assertSame('200', $mailbox->fresh()->gmail_inbox_cursor['start']);
        $this->assertDatabaseCount('mail_messages', 5);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'pageToken=next-page'));
        $this->assertFalse(MailMessage::query()->where('remote_id_hash', hash('sha256', 'new-e'))->sole()->unread);
    }

    public function test_gmail_expired_history_rebuilds_the_recent_inbox(): void
    {
        $base = 'https://gmail.googleapis.com/gmail/v1/users/me';
        Http::fake([
            $base.'/profile?*' => Http::sequence()->push(['historyId' => '100'])->push(['historyId' => '500']),
            $base.'/messages?*' => Http::sequence()->push(['messages' => [['id' => 'old']]])->push(['messages' => [['id' => 'new']]]),
            $base.'/messages/old?*' => Http::response(['labelIds' => ['INBOX'], 'internalDate' => '1780000000000']),
            $base.'/messages/new?*' => Http::response(['labelIds' => ['INBOX'], 'internalDate' => '1780000000000']),
            $base.'/history?*' => Http::response([], 404),
        ]);

        $owner = $this->owner('expired-history');
        $mailbox = $this->account($owner, 'google');
        $sync = route('admin.mail-center.inbox.sync', $mailbox);
        $this->actingAs($owner)->post($sync)->assertSessionHas('mail.inbox.result', 'succeeded');
        $this->assertSame('old', MailMessage::query()->sole()->remote_id);
        $this->post($sync)->assertSessionHas('mail.inbox.result', 'succeeded');
        $this->assertSame('500', $mailbox->fresh()->gmail_inbox_cursor['start']);
        $this->assertSame('new', MailMessage::query()->sole()->remote_id);
    }

    public function test_graph_reads_inbox_using_immutable_ids_and_expired_access_does_not_send_requests(): void
    {
        Http::fake([
            'https://graph.microsoft.com/v1.0/me/mailFolders/inbox/messages*' => Http::response(['@odata.deltaLink' => 'https://graph.microsoft.com/v1.0/me/mailFolders/inbox/messages/delta?$deltatoken=sample', 'value' => [[
                'id' => 'graph-a1',
                'conversationId' => 'graph-private-conversation',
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
        $this->assertSame(hash('sha256', 'graph-private-conversation'), MailMessage::query()->sole()->thread_key);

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
            'https://gmail.googleapis.com/gmail/v1/users/me/profile?*' => Http::response(['historyId' => '100']),
            'https://gmail.googleapis.com/gmail/v1/users/me/history?*' => Http::response(['historyId' => '101']),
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
        Http::assertSentCount(4);
        $this->assertSame('fixture-refresh', $mailbox->refresh()->credentials['refresh_token']);
        $this->assertStringNotContainsString('new-fixture-access', DB::table('mail_accounts')->value('credentials'));
    }

    public function test_disabling_a_mailbox_during_refresh_stops_follow_on_provider_calls(): void
    {
        config(['mail-center.oauth.microsoft' => ['client_id' => 'fixture-client', 'client_secret' => 'fixture-client-secret']]);
        $owner = $this->owner('disabled-during-refresh');
        $mailbox = $this->account($owner, 'microsoft');
        $mailbox->update([
            'credentials' => ['access_token' => 'expired-fixture-access', 'refresh_token' => 'fixture-refresh'],
            'access_expires_at' => now()->subMinute(),
        ]);
        Http::fake([
            'https://login.microsoftonline.com/common/oauth2/v2.0/token' => function (Request $request) use ($mailbox) {
                $this->assertSame('refresh_token', $request['grant_type']);
                $this->assertSame('fixture-refresh', $request['refresh_token']);
                MailAccount::query()->whereKey($mailbox->id)->update(['enabled' => false]);

                return Http::response([
                    'token_type' => 'Bearer', 'access_token' => 'rotated-access', 'refresh_token' => 'rotated-refresh', 'expires_in' => 3600,
                ]);
            },
        ]);

        $sync = route('admin.mail-center.inbox.sync', $mailbox);
        $this->actingAs($owner)->post($sync)->assertSessionHas('mail.inbox.result', 'failed');
        Http::assertSentCount(1);
        $this->assertFalse($mailbox->refresh()->enabled);
        $this->assertSame('expired-fixture-access', $mailbox->credentials['access_token']);
        $this->assertSame('fixture-refresh', $mailbox->credentials['refresh_token']);
        $this->assertNull($mailbox->last_synced_at);
        $this->post($sync)->assertNotFound();
    }

    public function test_owner_can_filter_and_order_the_unified_inbox_without_crossing_mailboxes(): void
    {
        $owner = $this->owner('unified');
        $other = $this->owner('unrelated');
        $gmail = $this->account($owner, 'google');
        $graph = $this->account($owner, 'microsoft');
        $foreign = $this->account($other, 'google');
        foreach ([
            [$gmail, 'Old unread', true, 30],
            [$graph, 'New unread', true, 10],
            [$graph, 'Read message', false, 20],
            [$foreign, 'Private other mailbox', true, 50],
        ] as [$account, $subject, $unread, $minutes]) {
            MailMessage::query()->create([
                'mail_account_id' => $account->id, 'remote_id_hash' => hash('sha256', $subject),
                'sender' => 'sender@example.test', 'subject' => $subject, 'snippet' => '',
                'unread' => $unread, 'received_at' => now()->subMinutes($minutes),
            ]);
        }

        $this->actingAs($owner)->get(route('admin.mail-center.inbox.index', ['read' => 'unread', 'sort' => 'oldest']))
            ->assertInertia(fn (Assert $page) => $page->has('messages.data', 2)
                ->where('messages.data.0.subject', 'Old unread')
                ->where('messages.data.1.subject', 'New unread'))
            ->assertDontSee('Private other mailbox');
        $this->get(route('admin.mail-center.inbox.index', ['account' => $graph->id, 'read' => 'read']))
            ->assertInertia(fn (Assert $page) => $page->has('messages.data', 1)->where('messages.data.0.subject', 'Read message'));
        Http::assertNothingSent();
    }

    public function test_folder_directory_reads_only_the_selected_enabled_owner_account(): void
    {
        $owner = $this->owner('folder-directory');
        $other = $this->owner('another-folder-directory');
        $gmail = $this->account($owner, 'google');
        $graph = $this->account($owner, 'microsoft');
        Http::fake([
            'https://gmail.googleapis.com/gmail/v1/users/me/labels?*' => Http::response([
                'labels' => [['id' => 'provider-label-id', 'name' => 'Projects/QA']],
            ]),
            'https://graph.microsoft.com/v1.0/me/mailFolders?*' => Http::response([
                '@odata.nextLink' => 'https://graph.microsoft.com/v1.0/me/mailFolders?page=2',
                'value' => [['id' => 'provider-folder-id', 'displayName' => 'Archive', 'unreadItemCount' => 3, 'childFolderCount' => 2]],
            ]),
        ]);
        $gmailUrl = route('admin.mail-center.inbox.folders', $gmail);
        $graphUrl = route('admin.mail-center.inbox.folders', $graph);
        $this->actingAs($other)->get($gmailUrl)->assertNotFound();
        Http::assertNothingSent();
        $this->actingAs($owner)->get($gmailUrl)->assertInertia(fn (Assert $page) => $page
            ->component('admin/mail-center/folders')->where('labelDirectory', true)->where('folders.0.name', 'Projects/QA'))
            ->assertDontSee('provider-label-id');
        $this->get($graphUrl)->assertInertia(fn (Assert $page) => $page
            ->where('labelDirectory', false)->where('limited', true)->where('folders.0.name', 'Archive')
            ->where('folders.0.unread', 3)->where('folders.0.hasChildren', true))->assertDontSee('provider-folder-id');
        Http::assertSentCount(2);

        $graph->enabled = false;
        $graph->save();
        $this->get($graphUrl)->assertNotFound();
        Http::assertSentCount(2);
    }

    public function test_provider_retry_after_blocks_sync_for_that_mailbox_without_resending(): void
    {
        $owner = $this->owner('backoff');
        $gmail = $this->account($owner, 'google');
        $graph = $this->account($owner, 'microsoft');
        $gmailBase = 'https://gmail.googleapis.com/gmail/v1/users/me';
        $graphBase = 'https://graph.microsoft.com/v1.0/me/mailFolders/inbox/messages/delta';
        Http::fake([
            $gmailBase.'/profile?*' => Http::sequence()->push([], 429, ['Retry-After' => '120'])->push(['historyId' => '100']),
            $gmailBase.'/messages?*' => Http::response([]),
            $graphBase.'?*' => Http::response(['value' => [], '@odata.deltaLink' => $graphBase.'?$deltatoken=checkpoint']),
        ]);

        $url = route('admin.mail-center.inbox.sync', $gmail);
        $this->actingAs($owner)->postJson($url)->assertTooManyRequests()->assertHeader('Retry-After', '120');
        $this->travel(40)->seconds();
        $this->postJson($url)->assertTooManyRequests()->assertHeader('Retry-After', '80');
        Http::assertSentCount(1);
        $this->assertNull($gmail->fresh()->gmail_inbox_cursor);
        $this->assertFalse($gmail->fresh()->sync_failed);
        $this->post(route('admin.mail-center.inbox.sync', $graph))->assertSessionHas('mail.inbox.result', 'succeeded');
        $this->travel(81)->seconds();
        $this->post($url)->assertSessionHas('mail.inbox.result', 'succeeded');
        Http::assertSentCount(4);
    }

    public function test_sync_route_keeps_its_owner_burst_limit_separate_from_inbox_navigation(): void
    {
        $first = $this->owner('local-limit');
        $second = $this->owner('local-limit-other');
        $mailbox = $this->account($first, 'google');
        $otherMailbox = $this->account($second, 'google');
        $base = 'https://gmail.googleapis.com/gmail/v1/users/me';
        Http::fake([
            $base.'/profile?*' => Http::response(['historyId' => '100']),
            $base.'/messages?*' => Http::response([]),
            $base.'/history?*' => Http::response(['historyId' => '100']),
        ]);

        $this->actingAs($first);
        for ($visit = 0; $visit < 8; $visit++) {
            $this->get(route('admin.mail-center.inbox.index'))->assertOk();
        }
        $sync = route('admin.mail-center.inbox.sync', $mailbox);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post($sync)->assertSessionHas('mail.inbox.result', 'succeeded');
        }
        $this->post($sync)->assertTooManyRequests();
        Http::assertSentCount(6);
        $this->actingAs($second)->post(route('admin.mail-center.inbox.sync', $otherMailbox))->assertSessionHas('mail.inbox.result', 'succeeded');
        Http::assertSentCount(8);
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
