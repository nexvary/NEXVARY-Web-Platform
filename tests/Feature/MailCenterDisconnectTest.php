<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MailAccount;
use App\Models\MailDelivery;
use App\Models\MailMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class MailCenterDisconnectTest extends TestCase
{
    use RefreshDatabase;

    public function test_gmail_disconnect_requires_a_disabled_owner_account_and_revokes_the_saved_grant(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://oauth2.googleapis.com/revoke' => Http::response()]);
        [$owner, $mailbox] = $this->fixture('primary', 'google');
        [$other] = $this->fixture('secondary', 'google');
        $url = route('admin.mail-center.accounts.destroy', $mailbox);
        $this->actingAs($other)->withSession(['auth.password_confirmed_at' => time()])->deleteJson($url)->assertNotFound();
        $this->actingAs($owner)->deleteJson($url)->assertUnprocessable()->assertJsonValidationErrors('disconnect');
        Http::assertNothingSent();

        $mailbox->forceFill(['enabled' => false])->save();
        MailMessage::query()->create([
            'mail_account_id' => $mailbox->id, 'remote_id_hash' => hash('sha256', 'cached'),
            'sender' => 'sender@example.test', 'subject' => 'Cached', 'snippet' => 'Cached preview',
            'unread' => false, 'received_at' => now(),
        ]);
        $outbox = MailDelivery::query()->create([
            'mail_account_id' => $mailbox->id, 'draft_id' => 1, 'message' => ['subject' => 'Pending'],
            'state' => 'sending', 'dispatch_at' => now(),
        ]);
        $this->deleteJson($url)->assertUnprocessable()->assertJsonValidationErrors('disconnect');
        Http::assertNothingSent();

        $outbox->update(['state' => 'queued']);
        $this->delete($url)->assertRedirect()->assertSessionHas('mail.account.result', 'revoked');
        $this->assertModelMissing($mailbox);
        $this->assertDatabaseCount('mail_messages', 0);
        $this->assertModelMissing($outbox);
        $this->assertModelExists($owner);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://oauth2.googleapis.com/revoke'
            && $request['token'] === 'refresh-fixture');
    }

    public function test_graph_disconnect_removes_local_credentials_without_broad_session_revocation(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        [$owner, $mailbox] = $this->fixture('primary', 'microsoft');
        $mailbox->forceFill(['enabled' => false])->save();
        $url = route('admin.mail-center.accounts.destroy', $mailbox);
        $this->actingAs($owner)->deleteJson($url)->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => time()])->delete($url)
            ->assertRedirect()->assertSessionHas('mail.account.result', 'microsoft_manual_revoke');
        $this->assertModelMissing($mailbox);
        Http::assertNothingSent();
    }

    private function fixture(string $name, string $provider): array
    {
        $owner = User::query()->create([
            'name' => 'Disconnect fixture', 'email' => $name.'-disconnect@example.test',
            'email_verified_at' => now(), 'password' => 'disposable-disconnect-password', 'role' => 'owner', 'is_admin' => true,
        ]);
        $mailbox = MailAccount::query()->create([
            'user_id' => $owner->id, 'provider' => $provider, 'address' => $owner->email,
            'remote_id_hash' => hash('sha256', $name), 'credentials' => ['refresh_token' => 'refresh-fixture'],
        ]);

        return [$owner, $mailbox];
    }
}
