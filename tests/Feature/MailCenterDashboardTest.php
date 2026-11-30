<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MailAccount;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use App\Models\MailMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MailCenterDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_only_owner_data_and_distinguishes_acceptance(): void
    {
        $this->withoutVite();
        $owner = $this->mailbox('primary', true);
        $this->mailbox('other', false);
        $url = route('admin.mail-center.dashboard');
        $this->getJson($url)->assertUnauthorized();
        $this->actingAs($owner)->get($url)
            ->assertInertia(fn (Assert $page) => $page->component('admin/mail-center/dashboard')
                ->where('counts.drafts', 1)
                ->where('counts.inbox', 1)
                ->where('counts.unread', 1)
                ->where('counts.accounts', 1)
                ->where('counts.accepted', 1)
                ->where('counts.failed', 0)
                ->where('providers.0.expired', 1)
                ->where('history.6.received', 1))
            ->assertDontSee('mailbox-fixture-credential');
    }

    private function mailbox(string $name, bool $unread): User
    {
        $owner = User::query()->create([
            'name' => 'Dashboard fixture',
            'email' => $name.'-dashboard@example.test',
            'email_verified_at' => now(),
            'password' => 'dashboard-fixture-password',
            'role' => 'owner',
            'is_admin' => true,
        ]);
        $account = MailAccount::query()->create([
            'user_id' => $owner->id,
            'provider' => 'google',
            'address' => $owner->email,
            'remote_id_hash' => hash('sha256', $name),
            'credentials' => ['access_token' => 'mailbox-fixture-credential'],
            'access_expires_at' => now()->subHour(),
        ]);
        $draft = MailDraft::query()->forceCreate(['user_id' => $owner->id, 'subject' => 'Dashboard draft']);
        MailMessage::query()->create([
            'mail_account_id' => $account->id,
            'remote_id_hash' => hash('sha256', 'message'),
            'sender' => 'sender@example.test',
            'subject' => 'Incoming message',
            'snippet' => 'body',
            'received_at' => now(),
            'unread' => $unread,
        ]);
        MailDelivery::query()->create([
            'mail_account_id' => $account->id,
            'draft_id' => $draft->id,
            'message' => ['subject' => 'Outgoing message', 'from' => $owner->email],
            'state' => $unread ? 'accepted' : 'failed',
            'dispatch_at' => now(),
        ]);

        return $owner;
    }
}
