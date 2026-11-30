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

final class MailCenterFoldersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
    }

    public function test_owner_browses_gmail_spam_trash_and_archive_without_importing_into_inbox(): void
    {
        $owner = $this->owner();
        $mailbox = $this->account($owner, 'google');
        $otherMailbox = $this->account($owner, 'google');
        $base = 'https://gmail.googleapis.com/gmail/v1/users/me';
        $contents = 'Available only by authorized download.';
        $part = ['mimeType' => 'text/plain', 'filename' => 'note.txt', 'body' => ['attachmentId' => 'attachment-ref', 'size' => strlen($contents)]];
        Http::fake([
            $base.'/labels?*' => Http::response(['labels' => [
                ['id' => 'SPAM', 'name' => 'Spam'],
                ['id' => 'TRASH', 'name' => 'Trash'],
            ]]),
            $base.'/messages/trashed-message/attachments/attachment-ref' => Http::response(['data' => base64_encode($contents)]),
            $base.'/messages/trashed-message?*' => fn (Request $request) => Http::response(str_contains($request->url(), 'format=full')
                ? ['payload' => ['mimeType' => 'multipart/mixed', 'parts' => [
                    ['mimeType' => 'text/plain', 'body' => ['data' => base64_encode('Trashed message text')]],
                    $part,
                ]]]
                : [
                    'internalDate' => '1780000000000',
                    'labelIds' => ['TRASH'],
                    'payload' => ['headers' => [['name' => 'Subject', 'value' => 'Trashed message']]],
                ]),
            $base.'/messages?*' => fn (Request $request) => Http::response(match (true) {
                str_contains($request->url(), 'pageToken=continuation') => [],
                str_contains($request->url(), 'labelIds=TRASH') => ['messages' => [['id' => 'trashed-message']], 'nextPageToken' => 'continuation'],
                default => [],
            }),
        ]);
        $root = route('admin.mail-center.inbox.folders', $mailbox);
        $page = $this->actingAs($owner)->get($root)->assertOk();
        [$spam, $trash, $archive] = $page->inertiaProps('folders');
        $this->get(route('admin.mail-center.inbox.folders', $otherMailbox).'?'.parse_url($trash['url'], PHP_URL_QUERY))->assertNotFound();
        Http::assertSentCount(1);
        $this->get($spam['url'])->assertInertia(fn (Assert $page) => $page->where('selectedFolder.name', 'Spam')->has('messages', 0));
        $this->get($archive['url'])->assertInertia(fn (Assert $page) => $page->where('selectedFolder.name', 'Archive')->has('messages', 0));

        $listed = $this->get($trash['url'])->assertInertia(fn (Assert $page) => $page
            ->where('selectedFolder.name', 'Trash')->where('moreMessages', true)->whereType('nextMessagesUrl', 'string')
            ->where('messages.0.subject', 'Trashed message'))
            ->assertDontSee('trashed-message');
        $next = $listed->inertiaProps('nextMessagesUrl');
        $this->assertStringNotContainsString('continuation', $next);
        $this->get(route('admin.mail-center.inbox.folders', $otherMailbox).'?'.parse_url($next, PHP_URL_QUERY))->assertNotFound();
        $this->get($next)->assertInertia(fn (Assert $page) => $page
            ->has('messages', 0)->where('nextMessagesUrl', null)->whereType('firstMessagesUrl', 'string'));
        $messageUrl = $listed->inertiaProps('messages.0.url');
        $this->actingAs($this->owner())->get($messageUrl)->assertNotFound();
        $message = $this->actingAs($owner)->get($messageUrl)->assertInertia(fn (Assert $page) => $page
            ->component('admin/mail-center/message')->where('backToFolder', true)
            ->where('message.body', 'Trashed message text')->where('message.attachments.0.name', 'note.txt'))
            ->assertDontSee($contents);
        $this->get($message->inertiaProps('message.attachments.0.url'))->assertOk()
            ->assertHeader('Content-Type', 'application/octet-stream')->assertContent($contents);
        $this->assertDatabaseCount('mail_messages', 0);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'labelIds=TRASH')
            && str_contains($request->url(), 'includeSpamTrash=true'));
        Http::assertSent(fn (Request $request): bool => str_contains(urldecode($request->url()), '-in:inbox -in:spam -in:trash -in:drafts'));
    }

    public function test_graph_child_folders_and_messages_use_fixed_endpoints_and_expiring_tokens(): void
    {
        $owner = $this->owner();
        $mailbox = $this->account($owner, 'microsoft');
        $base = 'https://graph.microsoft.com/v1.0/me/mailFolders';
        Http::fake([
            $base.'?*' => Http::sequence()
                ->push([
                    'value' => [['id' => 'folder/root+1', 'displayName' => 'Projects', 'childFolderCount' => 1]],
                    '@odata.nextLink' => strtolower($base).'?%24skip=50',
                ])
                ->push(['value' => [['id' => 'another-folder', 'displayName' => 'Second page folder']]]),
            $base.'/folder%2Froot%2B1/childFolders?*' => Http::response(['value' => [['id' => 'subfolder', 'displayName' => 'Operations']]]),
            $base.'/folder%2Froot%2B1/messages?%24skiptoken=opaque%2B%2F%3D' => Http::response([
                'value' => [['id' => 'second-page-id', 'subject' => 'Older Graph message', 'receivedDateTime' => '2026-11-10T09:00:00Z', 'isRead' => false]],
                '@odata.nextLink' => $base.'/another-folder/messages?%24skip=20',
            ]),
            $base.'/folder%2Froot%2B1/messages?*' => Http::response([
                'value' => [], '@odata.nextLink' => strtolower($base)."('folder%2Froot%2B1')/messages?%24skiptoken=opaque%2B%2F%3D",
            ]),
            $base.'/subfolder/messages?*' => Http::response(['value' => [[
                'id' => 'message/id+1', 'subject' => 'Operations mail', 'from' => ['emailAddress' => ['address' => 'sender@example.test']],
                'receivedDateTime' => '2026-11-20T09:00:00Z', 'isRead' => true,
            ]]]),
            'https://graph.microsoft.com/v1.0/me/messages/message%2Fid%2B1?*' => Http::response([
                'body' => ['contentType' => 'html', 'content' => '<p>Folder body</p><img src="https://example.test/pixel">'],
            ]),
        ]);
        $this->actingAs($owner);
        $directory = $this->get(route('admin.mail-center.inbox.folders', $mailbox))->assertOk();
        $this->get($directory->inertiaProps('nextDirectoryUrl'))->assertInertia(fn (Assert $page) => $page
            ->where('folders.0.name', 'Second page folder')->whereType('firstDirectoryUrl', 'string'));
        $root = $directory->inertiaProps('folders.0.url');
        $view = $this->get($root)->assertInertia(fn (Assert $page) => $page
            ->where('selectedFolder.name', 'Projects')->where('folders.0.name', 'Operations')
            ->where('moreMessages', true)->whereType('nextMessagesUrl', 'string')->has('messages', 0));
        $next = $view->inertiaProps('nextMessagesUrl');
        $this->assertStringNotContainsString('skiptoken', $next);
        $this->get($next)->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.subject', 'Older Graph message')->where('messages.0.unread', true)
            ->where('nextMessagesUrl', null)->where('moreMessages', true)->whereType('firstMessagesUrl', 'string'));
        Http::assertSent(fn (Request $request): bool => $request->url() === $base.'/folder%2Froot%2B1/messages?%24skiptoken=opaque%2B%2F%3D'
            && $request->hasHeader('Prefer', 'IdType="ImmutableId"'));
        $folder = $this->get($view->inertiaProps('folders.0.url'))->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.subject', 'Operations mail')->where('messages.0.unread', false));
        $this->get($folder->inertiaProps('messages.0.url'))->assertInertia(fn (Assert $page) => $page
            ->where('message.body', 'Folder body'))->assertDontSee('example.test/pixel');
        Http::assertSentCount(8);
        $this->travel(31)->minutes();
        $this->get($root)->assertNotFound();
        Http::assertSentCount(8);
    }

    public function test_gmail_folder_actions_refresh_provider_state_and_keep_the_inbox_cache_in_step(): void
    {
        $owner = $this->owner();
        $mailbox = $this->account($owner, 'google');
        $cached = MailMessage::query()->create([
            'mail_account_id' => $mailbox->id, 'remote_id_hash' => hash('sha256', 'older'), 'remote_id' => 'older',
            'sender' => 'sender@example.test', 'subject' => 'Older Gmail message', 'snippet' => '', 'unread' => true, 'received_at' => now(),
        ]);
        $labels = ['INBOX', 'UNREAD'];
        $base = 'https://gmail.googleapis.com/gmail/v1/users/me';
        Http::fake([
            $base.'/labels?*' => Http::response(['labels' => [['id' => 'INBOX', 'name' => 'Inbox']]]),
            $base.'/messages?*' => function (Request $request) use (&$labels) {
                parse_str(parse_url($request->url(), PHP_URL_QUERY), $query);
                if (isset($query['q']) || isset($query['pageToken'])) {
                    // An older list snapshot may still contain a moved message. Metadata decides membership.
                    return Http::response(['messages' => [['id' => 'older']]]);
                }

                return Http::response(in_array('INBOX', $labels, true) ? ['nextPageToken' => 'recent+more/='] : []);
            },
            $base.'/messages/older?*' => function () use (&$labels) {
                return Http::response([
                    'labelIds' => $labels, 'internalDate' => '1780000000000',
                    'payload' => ['headers' => [['name' => 'Subject', 'value' => 'Older Gmail message']]],
                ]);
            },
            $base.'/messages/older/modify' => function (Request $request) use (&$labels) {
                $labels = array_values(array_diff($labels, $request['removeLabelIds']));

                return Http::response(['id' => 'older', 'labelIds' => $labels]);
            },
        ]);
        $directory = $this->actingAs($owner)->get(route('admin.mail-center.inbox.folders', $mailbox))->assertOk();
        $first = $this->get($directory->inertiaProps('folders.0.url'))->assertOk();
        $next = $first->inertiaProps('nextMessagesUrl');
        $second = $this->get($next)->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.subject', 'Older Gmail message')->where('messages.0.unread', true));
        $messageUrl = $second->inertiaProps('messages.0.url');
        $read = $this->get($messageUrl)->inertiaProps('stateActions.read');
        $this->actingAs($this->owner())->post($read)->assertNotFound();
        $this->actingAs($owner)->post($read)->assertSessionHas('mail.inbox.action.status', 'succeeded');
        $this->assertFalse($cached->refresh()->unread);
        $message = $this->get($messageUrl)->assertInertia(fn (Assert $page) => $page
            ->where('message.unread', false)->whereType('stateActions.unread', 'string'));
        $this->get($message->inertiaProps('inboxUrl'))->assertInertia(fn (Assert $page) => $page->where('messages.0.unread', false));

        $move = $this->post($message->inertiaProps('stateActions.archive'))->assertStatus(303);
        $this->get($move->headers->get('Location'))->assertInertia(fn (Assert $page) => $page
            ->where('actionResult.status', 'succeeded')->has('messages', 0));
        $this->get($next)->assertInertia(fn (Assert $page) => $page->has('messages', 0));
        $this->get($directory->inertiaProps('folders.1.url'))->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.subject', 'Older Gmail message')->where('messages.0.unread', false));
        $this->assertModelMissing($cached);
    }

    public function test_graph_folder_actions_reflect_read_and_move_results_on_a_new_listing(): void
    {
        $owner = $this->owner();
        $mailbox = $this->account($owner, 'microsoft');
        $location = 'inbox-id';
        $read = false;
        $base = 'https://graph.microsoft.com/v1.0/me';
        Http::fake([
            $base.'/mailFolders?*' => Http::response(['value' => [
                ['id' => 'inbox-id', 'displayName' => 'Inbox'],
                ['id' => 'deleted-id', 'displayName' => 'Deleted Items'],
            ]]),
            $base.'/mailFolders/*/messages?*' => function (Request $request) use (&$location, &$read) {
                return Http::response(['value' => str_contains($request->url(), '/'.$location.'/') ? [[
                    'id' => 'graph-message', 'subject' => 'Graph folder action', 'isRead' => $read, 'receivedDateTime' => '2026-11-20T09:00:00Z',
                ]] : []]);
            },
            $base.'/messages/graph-message?*' => function () use (&$read) {
                return Http::response(['isRead' => $read, 'body' => ['contentType' => 'text', 'content' => 'Graph message body']]);
            },
            $base.'/messages/graph-message' => function (Request $request) use (&$read) {
                $this->assertSame('PATCH', $request->method());
                $read = $request['isRead'];

                return Http::response(['id' => 'graph-message', 'isRead' => $read]);
            },
            $base.'/messages/graph-message/move' => function (Request $request) use (&$location) {
                $this->assertSame('deleteditems', $request['destinationId']);
                $location = 'deleted-id';

                return Http::response(['id' => 'graph-message', 'parentFolderId' => $location], 201);
            },
        ]);
        $directory = $this->actingAs($owner)->get(route('admin.mail-center.inbox.folders', $mailbox))->assertOk();
        $inboxUrl = $directory->inertiaProps('folders.0.url');
        $messageUrl = $this->get($inboxUrl)->inertiaProps('messages.0.url');
        $message = $this->get($messageUrl)->assertInertia(fn (Assert $page) => $page->where('message.unread', true));
        $this->post($message->inertiaProps('stateActions.read'))->assertSessionHas('mail.inbox.action.status', 'succeeded');
        $this->get($inboxUrl)->assertInertia(fn (Assert $page) => $page->where('messages.0.unread', false));

        $move = $this->post($message->inertiaProps('stateActions.trash'))->assertStatus(303);
        $this->get($move->headers->get('Location'))->assertInertia(fn (Assert $page) => $page
            ->where('actionResult.status', 'succeeded')->has('messages', 0));
        $this->get($directory->inertiaProps('folders.1.url'))->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.subject', 'Graph folder action')->where('messages.0.unread', false));
        $this->assertDatabaseCount('mail_messages', 0);
    }

    public function test_folder_creation_requires_owner_and_valid_name_and_preserves_graph_parent(): void
    {
        $owner = $this->owner();
        $other = $this->owner();
        $gmail = $this->account($owner, 'google');
        $graph = $this->account($owner, 'microsoft');
        $graphBase = 'https://graph.microsoft.com/v1.0/me/mailFolders';
        $gmailEndpoint = 'https://gmail.googleapis.com/gmail/v1/users/me/labels';
        Http::fake([
            $gmailEndpoint => Http::sequence()->push(['id' => 'Label_12'])->push([], 403),
            $graphBase.'?*' => Http::response(['value' => [['id' => 'parent-id', 'displayName' => 'Work']]]),
            $graphBase.'/parent-id/childFolders' => Http::response(['id' => 'created-child'], 201),
            $graphBase.'/parent-id/messages?*' => Http::response(['value' => []]),
        ]);
        $url = route('admin.mail-center.folders.create', $gmail);
        $this->actingAs($other)->post($url, ['mail_folder_name' => 'Private'])->assertNotFound();
        $this->actingAs($owner)->postJson($url, ['mail_folder_name' => "Invalid\nName"])->assertUnprocessable();
        Http::assertNothingSent();
        $this->post($url, ['mail_folder_name' => 'متابعة البحث'])->assertSessionHas('mail.inbox.folder.ok', true);
        $this->post($url, ['mail_folder_name' => 'Denied label'])->assertSessionHas('mail.inbox.folder.ok', false);
        $listed = $this->get(route('admin.mail-center.inbox.folders', $graph))->assertOk();
        $parent = $listed->inertiaProps('folders.0.url');
        $child = $this->get($parent)->inertiaProps('createUrl');
        $this->post($child, ['mail_folder_name' => 'Internal review'])->assertSessionHas('mail.inbox.folder.ok', true);
        $this->assertDatabaseCount('mail_messages', 0);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === $gmailEndpoint && $request['name'] === 'متابعة البحث');
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === $graphBase.'/parent-id/childFolders' && $request['displayName'] === 'Internal review');
    }

    private function owner(): User
    {
        return User::query()->create([
            'name' => 'Mailbox owner', 'email' => fake()->unique()->safeEmail(), 'email_verified_at' => now(),
            'password' => 'disposable-folder-fixture', 'role' => 'owner', 'is_admin' => true,
        ]);
    }

    private function account(User $owner, string $provider): MailAccount
    {
        return MailAccount::query()->create([
            'user_id' => $owner->id, 'provider' => $provider, 'address' => fake()->unique()->safeEmail(),
            'remote_id_hash' => hash('sha256', fake()->unique()->uuid()), 'credentials' => ['access_token' => 'fixture-oauth'],
            'access_expires_at' => now()->addHour(),
        ]);
    }
}
