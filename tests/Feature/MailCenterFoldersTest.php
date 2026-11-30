<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MailAccount;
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
            $base.'/messages?*' => fn (Request $request) => Http::response(str_contains($request->url(), 'labelIds=TRASH')
                ? ['messages' => [['id' => 'trashed-message']], 'nextPageToken' => 'continuation']
                : []),
        ]);
        $root = route('admin.mail-center.inbox.folders', $mailbox);
        $page = $this->actingAs($owner)->get($root)->assertOk();
        [$spam, $trash, $archive] = $page->inertiaProps('folders');
        $this->get(route('admin.mail-center.inbox.folders', $otherMailbox).'?'.parse_url($trash['url'], PHP_URL_QUERY))->assertNotFound();
        Http::assertSentCount(1);
        $this->get($spam['url'])->assertInertia(fn (Assert $page) => $page->where('selectedFolder.name', 'Spam')->has('messages', 0));
        $this->get($archive['url'])->assertInertia(fn (Assert $page) => $page->where('selectedFolder.name', 'Archive')->has('messages', 0));

        $listed = $this->get($trash['url'])->assertInertia(fn (Assert $page) => $page
            ->where('selectedFolder.name', 'Trash')->where('moreMessages', true)
            ->where('messages.0.subject', 'Trashed message'))
            ->assertDontSee('trashed-message');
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
            $base.'?*' => Http::response(['value' => [['id' => 'folder/root+1', 'displayName' => 'Projects', 'childFolderCount' => 1]]]),
            $base.'/folder%2Froot%2B1/childFolders?*' => Http::response(['value' => [['id' => 'subfolder', 'displayName' => 'Operations']]]),
            $base.'/folder%2Froot%2B1/messages?*' => Http::response(['value' => [], '@odata.nextLink' => 'https://example.test/never-follow']),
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
        $root = $directory->inertiaProps('folders.0.url');
        $view = $this->get($root)->assertInertia(fn (Assert $page) => $page
            ->where('selectedFolder.name', 'Projects')->where('folders.0.name', 'Operations')
            ->where('moreMessages', true)->has('messages', 0));
        $folder = $this->get($view->inertiaProps('folders.0.url'))->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.subject', 'Operations mail')->where('messages.0.unread', false));
        $this->get($folder->inertiaProps('messages.0.url'))->assertInertia(fn (Assert $page) => $page
            ->where('message.body', 'Folder body'))->assertDontSee('example.test/pixel');
        Http::assertSentCount(5);
        $this->travel(31)->minutes();
        $this->get($root)->assertNotFound();
        Http::assertSentCount(5);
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
