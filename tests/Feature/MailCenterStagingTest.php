<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\MailCenter\Delivery\StagingRecipients;
use App\Models\MailAccount;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use App\Models\MailIdentity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class MailCenterStagingTest extends TestCase
{
    use RefreshDatabase;

    public function test_staging_requires_exact_recipients_in_all_groups_before_queue_and_dispatch(): void
    {
        $this->app['env'] = 'staging';
        Http::preventStrayRequests();
        Http::fake(['https://gmail.googleapis.com/gmail/v1/users/me/messages/send' => Http::response(['id' => 'accepted'])]);
        [$draft, $url, $confirmation] = $this->confirmedDraft();

        config(['mail-center.staging_recipients' => 'to@example.test, cc@example.test']);
        $this->post($url, $confirmation)->assertSessionHasErrors([
            'confirm_delivery' => __('mail_center.staging_recipient_blocked'),
        ]);
        $this->assertDatabaseCount('mail_deliveries', 0);

        config(['mail-center.staging_recipients' => 'to@example.test, cc@example.test, bcc@EXAMPLE.TEST']);
        $this->post($url, $confirmation)->assertStatus(303)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('mail_deliveries', 1);
        Http::assertNothingSent();

        config(['mail-center.staging_recipients' => 'to@example.test, cc@example.test']);
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->assertSame('failed', MailDelivery::query()->where('draft_id', $draft->id)->sole()->state);
        Http::assertNothingSent();
    }

    public function test_approved_staging_mail_can_be_dispatched(): void
    {
        $this->app['env'] = 'staging';
        config(['mail-center.staging_recipients' => 'to@example.test, cc@example.test, bcc@example.test']);
        Http::preventStrayRequests();
        Http::fake(['https://gmail.googleapis.com/gmail/v1/users/me/messages/send' => Http::response(['id' => 'accepted'])]);
        [, $url, $confirmation] = $this->confirmedDraft();

        $this->post($url, $confirmation)->assertStatus(303)->assertSessionHasNoErrors();
        $this->artisan('mail-center:dispatch')->assertSuccessful();

        $this->assertSame('accepted', MailDelivery::query()->sole()->state);
        Http::assertSentCount(1);
    }

    public function test_staging_denies_unconfigured_or_malformed_allowlists_and_exact_aliases(): void
    {
        $this->app['env'] = 'staging';
        foreach (['', 'to@example.test,*@example.test'] as $configuration) {
            config(['mail-center.staging_recipients' => $configuration]);
            $this->assertFalse(StagingRecipients::configured());
            $this->assertFalse(StagingRecipients::allows(['to@example.test']));
        }

        config(['mail-center.staging_recipients' => 'to@example.test']);
        $this->assertFalse(StagingRecipients::allows(['to+extra@example.test']));
        $this->assertFalse(StagingRecipients::allows([]));

        $this->app['env'] = 'production';
        $this->assertTrue(StagingRecipients::allows(['unlisted@example.test']));
    }

    /** @return array{MailDraft, string, array} */
    private function confirmedDraft(): array
    {
        $owner = User::query()->create([
            'name' => 'Stage QA',
            'email' => 'owner@example.test',
            'password' => 'disposable-staging-test-password',
            'email_verified_at' => now(),
            'role' => 'owner',
            'is_admin' => true,
        ]);
        $mailbox = MailAccount::query()->create([
            'user_id' => $owner->id,
            'provider' => 'google',
            'remote_id_hash' => hash('sha256', 'staging-account'),
            'address' => 'sender@example.test',
            'credentials' => ['access_token' => 'fake-access-token'],
            'access_expires_at' => now()->addHour(),
        ]);
        $identity = MailIdentity::query()->create([
            'mail_account_id' => $mailbox->id,
            'label' => 'Stage QA',
            'locale' => 'en',
            'active' => true,
        ]);
        $draft = new MailDraft([
            'subject' => 'Stage subject',
            'body' => 'Stage message',
            'recipients' => ['to@example.test'],
            'recipient_groups' => ['cc' => ['cc@example.test'], 'bcc' => ['bcc@example.test']],
        ]);
        $draft->user_id = $owner->id;
        $draft->save();

        $preview = $this->withoutVite()->actingAs($owner)
            ->get(route('admin.mail-center.privacy', ['draft' => $draft, 'identity' => $identity->id]))->assertOk();

        return [$draft, route('admin.mail-center.outbox.queue', $draft), [
            '_token' => csrf_token(),
            'identity' => $identity->id,
            'confirm_delivery' => true,
            'delivery_token' => $preview->inertiaProps('deliveryToken'),
        ]];
    }
}
