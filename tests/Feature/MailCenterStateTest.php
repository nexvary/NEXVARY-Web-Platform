<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\MailCenter\Mailbox\InboxSynchronization;
use App\Models\MailAccount;
use App\Models\MailMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MailCenterStateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
    }

    public function test_gmail_updates_read_and_star_flags_only_after_matching_confirmation(): void
    {
        [$owner, $mailbox, $message] = $this->fixture('google');
        [$other] = $this->fixture('google', 'foreign');
        $base = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/fixture';
        Http::fake([
            $base.'/modify' => Http::sequence()
                ->push(['id' => 'someone-else', 'labelIds' => ['INBOX']])
                ->push(['id' => 'fixture', 'labelIds' => ['INBOX']])
                ->push(['id' => 'fixture', 'labelIds' => ['INBOX', 'STARRED']])
                ->push(['id' => 'fixture', 'labelIds' => ['INBOX', 'STARRED', 'UNREAD']])
                ->push(['id' => 'fixture', 'labelIds' => ['INBOX', 'UNREAD']]),
        ]);
        $url = fn (string $operation): string => route('admin.mail-center.inbox.state', [$message, $operation]);
        $this->actingAs($other)->post($url('read'))->assertNotFound();
        Http::assertNothingSent();

        $this->actingAs($owner)->post($url('read'))->assertSessionHas('mail.inbox.action.status', 'failed');
        $this->assertTrue($message->refresh()->unread);
        $this->assertSame(0, $mailbox->refresh()->mailbox_revision);
        $this->post($url('read'))->assertSessionHas('mail.inbox.action.status', 'succeeded');
        $this->assertFalse($message->refresh()->unread);
        $this->post($url('star'))->assertSessionHas('mail.inbox.action.status', 'succeeded');
        $this->assertTrue($message->refresh()->starred);
        $this->get(route('admin.mail-center.inbox.index', ['star' => '1']))->assertInertia(fn (Assert $page) => $page
            ->where('starred', true)->has('messages.data', 1)->where('messages.data.0.id', $message->id));
        $this->post($url('unread'))->assertSessionHas('mail.inbox.action.status', 'succeeded');
        $this->assertTrue($message->refresh()->unread);
        $this->post($url('unstar'))->assertSessionHas('mail.inbox.action.status', 'succeeded');
        $this->assertFalse($message->refresh()->starred);
        $this->assertSame(4, $mailbox->refresh()->mailbox_revision);
        Http::assertSent(fn (Request $request): bool => $request->url() === $base.'/modify' && $request['addLabelIds'] === ['STARRED']);
    }

    public function test_gmail_moves_confirmed_messages_out_of_the_cache_and_preserves_unconfirmed_ones(): void
    {
        [$owner, $mailbox, $archive] = $this->fixture('google', 'archive');
        $spam = $this->message($mailbox, 'spam');
        $trash = $this->message($mailbox, 'trash');
        $base = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/';
        Http::fake([
            $base.'archive/modify' => Http::response(['id' => 'archive', 'labelIds' => []]),
            $base.'spam/modify' => Http::sequence()
                ->push(['id' => 'spam', 'labelIds' => ['INBOX']])
                ->push(['id' => 'spam', 'labelIds' => ['SPAM']]),
            $base.'trash/trash' => Http::response(['id' => 'trash', 'labelIds' => ['TRASH']]),
        ]);
        $this->actingAs($owner);
        $this->post(route('admin.mail-center.inbox.state', [$archive, 'archive']))
            ->assertRedirect(route('admin.mail-center.inbox.index', ['account' => $mailbox->id]));
        $this->assertModelMissing($archive);
        $this->post(route('admin.mail-center.inbox.state', [$spam, 'spam']))->assertSessionHas('mail.inbox.action.status', 'failed');
        $this->assertModelExists($spam);
        $this->post(route('admin.mail-center.inbox.state', [$spam, 'spam']))->assertSessionHas('mail.inbox.action.status', 'succeeded');
        $this->assertModelMissing($spam);
        $this->post(route('admin.mail-center.inbox.state', [$trash, 'trash']))->assertSessionHas('mail.inbox.action.status', 'succeeded');
        $this->assertModelMissing($trash);
        Http::assertSent(fn (Request $request): bool => $request->url() === $base.'spam/modify'
            && $request['addLabelIds'] === ['SPAM'] && $request['removeLabelIds'] === ['INBOX']);
    }

    public function test_graph_sets_flags_and_uses_provider_folder_destinations(): void
    {
        [$owner, $mailbox, $message] = $this->fixture('microsoft', 'graph/id+1');
        $base = 'https://graph.microsoft.com/v1.0/me/messages/';
        $moveModes = ['archive' => 'archive', 'spam' => 'junkemail', 'trash' => 'deleteditems'];
        Http::fake([
            $base.'graph%2Fid%2B1' => Http::sequence()
                ->push(['id' => 'graph/id+1', 'isRead' => true])
                ->push(['id' => 'graph/id+1', 'flag' => ['flagStatus' => 'flagged']]),
            $base.'*/move' => Http::response(['id' => 'moved'], 201),
        ]);
        $this->actingAs($owner);
        $this->post(route('admin.mail-center.inbox.state', [$message, 'read']))->assertSessionHas('mail.inbox.action.status', 'succeeded');
        $this->post(route('admin.mail-center.inbox.state', [$message, 'star']))->assertSessionHas('mail.inbox.action.status', 'succeeded');
        $this->assertFalse($message->refresh()->unread);
        $this->assertTrue($message->starred);
        foreach ($moveModes as $action => $destination) {
            $moving = $this->message($mailbox, $action);
            $this->post(route('admin.mail-center.inbox.state', [$moving, $action]))->assertSessionHas('mail.inbox.action.status', 'succeeded');
            $this->assertModelMissing($moving);
            Http::assertSent(fn (Request $request): bool => $request->url() === $base.$action.'/move'
                && $request->hasHeader('Prefer', 'IdType="ImmutableId"') && $request['destinationId'] === $destination);
        }
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
            && $request->url() === $base.'graph%2Fid%2B1' && ($request->data()['flag'] ?? null) === ['flagStatus' => 'flagged']);
    }

    public function test_an_in_flight_sync_cannot_undo_newly_confirmed_mailbox_changes(): void
    {
        [$owner, $mailbox, $item] = $this->fixture('google');
        $base = 'https://gmail.googleapis.com/gmail/v1/users/me';
        Http::fake([
            $base.'/profile?*' => Http::response(['historyId' => '100']),
            $base.'/messages?*' => Http::response(['messages' => [['id' => 'fixture']]]),
            $base.'/messages/fixture?*' => function () use ($mailbox, $item) {
                $mailbox->fresh()->increment('mailbox_revision');
                $item->update(['unread' => false]);

                return Http::response(['internalDate' => '1780000000000', 'labelIds' => ['INBOX', 'UNREAD']]);
            },
        ]);
        $this->assertSame('changed', app(InboxSynchronization::class)->sync($mailbox->fresh()));
        $this->assertFalse($item->refresh()->unread);
        $this->assertNull($mailbox->refresh()->gmail_inbox_cursor);
    }

    private function fixture(string $provider, string $remote = 'fixture'): array
    {
        $owner = User::query()->create([
            'name' => 'Mailbox owner', 'email' => fake()->unique()->safeEmail(), 'email_verified_at' => now(),
            'password' => 'disposable-state-fixture', 'role' => 'owner', 'is_admin' => true,
        ]);
        $mailbox = MailAccount::query()->create([
            'user_id' => $owner->id, 'provider' => $provider, 'address' => $owner->email,
            'remote_id_hash' => hash('sha256', $owner->email), 'credentials' => ['access_token' => 'fixture-oauth'],
            'access_expires_at' => now()->addHour(),
        ]);

        return [$owner, $mailbox, $this->message($mailbox, $remote)];
    }

    private function message(MailAccount $mailbox, string $remote): MailMessage
    {
        return MailMessage::query()->create([
            'mail_account_id' => $mailbox->id, 'remote_id_hash' => hash('sha256', $remote), 'remote_id' => $remote,
            'sender' => 'sender@example.test', 'subject' => 'Mail state fixture', 'snippet' => '', 'unread' => true, 'received_at' => now(),
        ]);
    }
}
