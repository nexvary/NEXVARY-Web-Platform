<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\MailCenter\Delivery\DispatchOutbox;
use App\Models\MailAccount;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use App\Models\MailIdentity;
use App\Models\MailLibraryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class MailCenterDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private const GMAIL_SEND = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send';

    private const GRAPH_SEND = 'https://graph.microsoft.com/v1.0/me/sendMail';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    public function test_gmail_sends_the_owner_confirmed_independent_message_once_without_platform_branding(): void
    {
        Http::fake([self::GMAIL_SEND => Http::response(['id' => 'accepted'])]);
        [$owner, $draft, $identity] = $this->fixtures('google');
        $queue = route('admin.mail-center.outbox.queue', $draft);
        $this->actingAs($owner)->postJson($queue, ['identity' => $identity->id])->assertUnprocessable();
        $data = $this->confirmation($draft, $identity);
        $this->post($queue, $data)->assertRedirect();
        $this->post($queue, $data)->assertRedirect();
        $this->assertDatabaseCount('mail_deliveries', 1);
        $this->assertStringNotContainsString('Private delivery', DB::table('mail_deliveries')->value('message'));
        Http::assertNothingSent();

        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(1);
        $this->assertSame('accepted', MailDelivery::query()->sole()->state);
        Http::assertSent(function (Request $request): bool {
            $message = base64_decode(strtr($request['raw'], '-_', '+/'), true);
            $this->assertStringContainsString('From: Independent Researcher <independent@example.test>', $message);
            $this->assertStringContainsString('To: recipient@example.test', $message);
            $this->assertStringContainsString('Cc: cc@example.test', $message);
            $this->assertStringContainsString('Bcc: private-copy@example.test', $message);
            $this->assertStringContainsString('Personal signature', $message);
            $this->assertStringContainsString('Content-Disposition: attachment', $message);
            $this->assertMatchesRegularExpression('/filename="?notes\.txt"?/i', $message);
            $this->assertStringNotContainsStringIgnoringCase('nexvary', $message);

            return $request->url() === self::GMAIL_SEND;
        });
    }

    public function test_mailbox_brand_is_scoped_and_bound_to_the_confirmed_mime_snapshot(): void
    {
        $this->withoutVite();
        config(['nexvary.edition' => 'mail-center', 'mail-center.rich_templates' => true]);
        $this->artisan('migrate', ['--path' => ['app/MailCenter/Database/Migrations/2026_12_01_072000_add_brand_to_mail_accounts.php']])->assertSuccessful();
        Http::fake([self::GMAIL_SEND => Http::response(['id' => 'accepted'])]);
        [$owner, $draft, $identity] = $this->fixtures('google');
        $draft->update(['body' => '<p>Rich fixture</p>', 'body_format' => MailDraft::RICH_TEXT]);
        $this->actingAs($owner);
        $previous = $this->confirmation($draft, $identity);
        $brand = route('admin.mail-center.identities.brand', $identity->mail_account_id);
        $img = static fn () => UploadedFile::fake()->createWithContent('graphic.png', file_get_contents(base_path('tests/Fixtures/mail-privacy.png')));
        $data = ['enabled' => true, 'label' => 'Research group', 'layout' => 'card', 'font' => 'Verdana', 'color' => '#235861'];
        $this->post($brand, $data + ['logo' => $img(), 'seal' => $img()])->assertRedirect();
        $this->assertStringNotContainsString('Research group', DB::table('mail_accounts')->value('mail_brand'));
        $identity = $identity->fresh();
        $queue = route('admin.mail-center.outbox.queue', $draft);
        $this->postJson($queue, $previous)->assertUnprocessable();
        $this->post($queue, $this->confirmation($draft, $identity))->assertRedirect();
        $message = MailDelivery::query()->sole()->message;
        $this->assertStringContainsString('Research group', $message['body']);
        $this->assertStringContainsString('#235861', $message['htmlBody']);
        $logo = $message['attachments'][1]['contentId'];
        $seal = $message['attachments'][2]['contentId'];
        $this->assertStringContainsString('cid:'.$logo, $message['htmlBody']);
        $this->assertCount(3, $message['attachments']);
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSent(function (Request $request) use ($logo, $seal): bool {
            $mime = base64_decode(strtr($request['raw'], '-_', '+/'), true);
            $this->assertStringContainsString('Content-ID: <'.$logo.'>', $mime);
            $this->assertStringContainsString('Content-ID: <'.$seal.'>', $mime);
            $this->assertStringContainsString('multipart/related', $mime);

            return $request->url() === self::GMAIL_SEND;
        });
    }

    public function test_format_change_requires_new_confirmation_and_graph_sends_sanitized_html(): void
    {
        Http::fake([self::GRAPH_SEND => Http::response(status: 202)]);
        [$owner, $draft, $identity] = $this->fixtures('microsoft');
        $this->actingAs($owner);
        $draft->update(['body' => "**Private** [Link](https://example.test/brief)\n\n![label](https://example.test/pixel)"]);
        $identity->update(['signature' => '<em>Independent</em>']);
        $confirmation = $this->confirmation($draft, $identity);
        $draft->update(['body_format' => MailDraft::FORMATTED]);
        $queue = route('admin.mail-center.outbox.queue', $draft);
        $this->post($queue, $confirmation)->assertSessionHasErrors('confirm_delivery');
        $this->assertDatabaseCount('mail_deliveries', 0);

        $preview = $this->get(route('admin.mail-center.privacy', $draft))->assertOk();
        $this->assertStringContainsString('<strong>Private</strong> Link', $preview->inertiaProps('preview.htmlBody'));
        $this->assertStringNotContainsString('href=', $preview->inertiaProps('preview.htmlBody'));
        $this->assertSame(['https://example.test/brief'], $preview->inertiaProps('preview.links'));
        $this->assertStringNotContainsString('pixel', json_encode($preview->inertiaProps('preview'), JSON_THROW_ON_ERROR));
        $this->post($queue, $this->confirmation($draft, $identity))->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('Private', DB::table('mail_deliveries')->value('message'));
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request): bool {
            $body = $request['message']['body'];
            $this->assertSame('HTML', $body['contentType']);
            $this->assertStringContainsString('<strong>Private</strong> <a href="https://example.test/brief">Link</a>', $body['content']);
            $this->assertStringContainsString('&lt;em&gt;Independent&lt;/em&gt;', $body['content']);
            $this->assertStringNotContainsString('pixel', $body['content']);

            return $request->url() === self::GRAPH_SEND;
        });
    }

    public function test_gmail_formats_mime_and_privacy_preview_redacts_markdown_credentials(): void
    {
        Http::fake([self::GMAIL_SEND => Http::response(['id' => 'accepted'])]);
        [$owner, $draft, $identity] = $this->fixtures('google');
        $this->actingAs($owner);
        $draft->update(['body_format' => MailDraft::FORMATTED, 'body' => '**Password:** hidden-in-formatted-preview']);
        $preview = $this->withoutVite()->get(route('admin.mail-center.privacy', $draft))->assertOk();
        $this->assertTrue($preview->inertiaProps('preview.flags.credentials'));
        $this->assertNull($preview->inertiaProps('preview.htmlBody'));
        $this->assertStringNotContainsString('hidden-in-formatted-preview', $preview->inertiaProps('preview.body'));

        $draft->update(['body' => '**Invitation**']);
        $this->post(route('admin.mail-center.outbox.queue', $draft), $this->confirmation($draft, $identity))
            ->assertSessionHasNoErrors();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request): bool {
            $mime = quoted_printable_decode(base64_decode(strtr($request['raw'], '-_', '+/'), true));
            $this->assertStringContainsString('multipart/alternative', $mime);
            $this->assertStringContainsString('text/plain', $mime);
            $this->assertStringContainsString('text/html', $mime);
            $this->assertStringContainsString('<strong>Invitation</strong>', $mime);
            $this->assertStringContainsString('Content-Disposition: attachment', $mime);

            return $request->url() === self::GMAIL_SEND;
        });
    }

    public function test_rich_composition_reaches_the_outbox_as_safe_html_and_readable_text(): void
    {
        Http::fake([self::GMAIL_SEND => Http::response(['id' => 'accepted'])]);
        [$owner, $draft, $identity] = $this->fixtures('google');
        $this->actingAs($owner)->put(route('admin.mail-center.drafts.update', $draft), [
            'mail_recipients' => $draft->recipients,
            'mail_subject' => 'Formatted message',
            'mail_body_format' => MailDraft::RICH_TEXT,
            'mail_body' => '<p style="text-align: right"><u>Rich</u> <a href="https://example.test/guide">Guide</a></p>',
        ])->assertSessionHasNoErrors();
        $draft->refresh();

        $preview = $this->withoutVite()->get(route('admin.mail-center.privacy', $draft))->assertOk();
        $this->assertStringContainsString('<u>Rich</u> Guide', $preview->inertiaProps('preview.htmlBody'));
        $this->assertSame([
            'id' => $draft->attachments()->sole()->id,
            'name' => 'notes.txt',
            'media_type' => 'text/plain',
            'size' => 6,
        ], $preview->inertiaProps('attachmentInfo.0'));
        $this->assertSame(['https://example.test/guide'], $preview->inertiaProps('preview.links'));
        $this->assertStringNotContainsString('href=', $preview->inertiaProps('preview.htmlBody'));

        $this->post(route('admin.mail-center.outbox.queue', $draft), $this->confirmation($draft, $identity))
            ->assertSessionHasNoErrors();
        Http::assertNothingSent();
        $message = MailDelivery::query()->sole()->message;
        $this->assertStringContainsString('Rich Guide (https://example.test/guide)', $message['body']);
        $this->assertStringContainsString('<p dir="auto" style="text-align: right"><u>Rich</u>', $message['htmlBody']);
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => str_contains(
            quoted_printable_decode(base64_decode(strtr($request['raw'], '-_', '+/'), true)),
            '<u>Rich</u> <a href="https://example.test/guide">Guide</a>',
        ));
    }

    public function test_delivery_can_be_scheduled_cancelled_and_rescheduled_without_dispatching_early(): void
    {
        Http::fake([self::GRAPH_SEND => Http::response(status: 202)]);
        [$owner, $draft, $identity] = $this->fixtures('microsoft');
        $queue = route('admin.mail-center.outbox.queue', $draft);
        $this->actingAs($owner);
        $data = $this->confirmation($draft, $identity);
        $this->post($queue, $data + ['dispatch_at' => now()->addHour()->format('Y-m-d\\TH:i:sP')])
            ->assertSessionHasNoErrors();
        $delivery = MailDelivery::query()->sole();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertNothingSent();

        $this->withoutVite();
        $this->get(route('admin.mail-center.outbox.scheduled'))->assertInertia(fn (Assert $page) => $page
            ->where('view', 'scheduled')->has('deliveries.data', 1)->where('deliveries.data.0.id', $delivery->id)
            ->where('deliveries.data.0.cancelUrl', route('admin.mail-center.outbox.cancel', $delivery, false))
            ->missing('deliveries.data.0.bcc'));
        $this->get(route('admin.mail-center.outbox.sent'))->assertInertia(fn (Assert $page) => $page->has('deliveries.data', 0));
        $this->delete(route('admin.mail-center.outbox.cancel', $delivery))->assertRedirect();
        $this->assertSame('cancelled', $delivery->refresh()->state);
        $this->travel(2)->hours();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertNothingSent();

        $identity->mailbox->update(['access_expires_at' => now()->addHour()]);
        $this->postJson($queue, $data)->assertUnprocessable()->assertJsonValidationErrors('confirm_delivery');
        $this->assertSame('cancelled', $delivery->refresh()->state);
        $this->post($queue, $this->confirmation($draft, $identity))->assertSessionHasNoErrors();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === self::GRAPH_SEND
            && $request['message']['from']['emailAddress']['address'] === 'independent@example.test'
            && $request['message']['body']['contentType'] === 'Text'
            && $request['message']['ccRecipients'][0]['emailAddress']['address'] === 'cc@example.test'
            && $request['message']['bccRecipients'][0]['emailAddress']['address'] === 'private-copy@example.test'
            && $request['message']['attachments'][0]['name'] === 'notes.txt'
            && $request['message']['attachments'][0]['contentBytes'] === base64_encode('A note'));
        $this->assertSame('accepted', $delivery->refresh()->state);
        $this->get(route('admin.mail-center.outbox.scheduled'))->assertInertia(fn (Assert $page) => $page->has('deliveries.data', 0));
        $this->get(route('admin.mail-center.outbox.sent'))->assertInertia(fn (Assert $page) => $page
            ->where('view', 'sent')->has('deliveries.data', 1)->where('deliveries.data.0.id', $delivery->id)
            ->where('deliveries.data.0.activityAt', $delivery->updated_at->toIso8601String())
            ->where('deliveries.data.0.cancelUrl', null)->missing('deliveries.data.0.bcc'));
    }

    public static function dispatchTimings(): array
    {
        return [
            'one-minute cron' => [1, 2, 59],
            'five-minute cron' => [0, 5, 239],
            'missed five-minute execution' => [0, 10, 539],
            'recovery after extended downtime' => [0, 25, 1439],
        ];
    }

    #[DataProvider('dispatchTimings')]
    public function test_dispatch_recovers_due_delivery_at_the_next_tick(int $previousTickMinutes, int $nextTickMinutes, int $delaySeconds): void
    {
        $start = now()->toImmutable()->startOfMinute();
        $this->travelTo($start);
        Http::fake([self::GMAIL_SEND => Http::response(['id' => 'accepted'])]);
        [$owner, $draft, $identity] = $this->fixtures('google');
        $this->actingAs($owner);
        $due = $start->addSeconds(61);
        $this->post(route('admin.mail-center.outbox.queue', $draft), $this->confirmation($draft, $identity) + [
            'dispatch_at' => $due->format('Y-m-d\\TH:i:sP'),
        ])->assertSessionHasNoErrors();

        $this->travelTo($start->addMinutes($previousTickMinutes));
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertNothingSent();

        $this->travelTo($start->addMinutes($nextTickMinutes));
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $delivery = MailDelivery::query()->sole();
        $this->assertSame('accepted', $delivery->state);
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame($delaySeconds, $delivery->updated_at->getTimestamp() - $due->getTimestamp());
        Http::assertSentCount(1);
    }

    public function test_overdue_delivery_can_be_cancelled_before_the_next_tick(): void
    {
        $start = now()->toImmutable()->startOfMinute();
        $this->travelTo($start);
        Http::fake();
        [$owner, $draft, $identity] = $this->fixtures('google');
        $this->actingAs($owner);
        $this->post(route('admin.mail-center.outbox.queue', $draft), $this->confirmation($draft, $identity) + [
            'dispatch_at' => $start->addMinute()->format('Y-m-d\\TH:i:sP'),
        ])->assertSessionHasNoErrors();
        $delivery = MailDelivery::query()->sole();

        $this->travelTo($start->addMinutes(3));
        $this->delete(route('admin.mail-center.outbox.cancel', $delivery))->assertRedirect();
        $this->travelTo($start->addMinutes(5));
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->assertSame('cancelled', $delivery->refresh()->state);
        Http::assertNothingSent();
    }

    public function test_five_minute_ticks_respect_retry_after_and_do_not_replay_an_ambiguous_result(): void
    {
        $start = now()->toImmutable()->startOfMinute();
        $this->travelTo($start);
        Http::fake([self::GMAIL_SEND => Http::sequence()->push([], 429, ['Retry-After' => '360'])->push([], 503)]);
        [$owner, $draft, $identity] = $this->fixtures('google');
        $this->actingAs($owner);
        $this->post(route('admin.mail-center.outbox.queue', $draft), $this->confirmation($draft, $identity))
            ->assertSessionHasNoErrors();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $delivery = MailDelivery::query()->sole();
        $this->assertSame($start->addMinutes(6)->getTimestamp(), $delivery->dispatch_at->getTimestamp());

        $this->travelTo($start->addMinutes(5));
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(1);
        $this->assertSame('queued', $delivery->refresh()->state);

        $this->travelTo($start->addMinutes(10));
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->travelTo($start->addMinutes(15));
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->assertSame('deferred', $delivery->refresh()->state);
        Http::assertSentCount(2);
    }

    public function test_provider_throttling_reschedules_once_and_ambiguous_result_does_not_retry(): void
    {
        Http::fake([self::GMAIL_SEND => Http::sequence()->push([], 429, ['Retry-After' => '240'])->push([], 503)]);
        [$owner, $draft, $identity] = $this->fixtures('google');
        $this->actingAs($owner);
        $this->post(route('admin.mail-center.outbox.queue', $draft), $this->confirmation($draft, $identity))->assertSessionHasNoErrors();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $delivery = MailDelivery::query()->sole();
        $this->assertSame('queued', $delivery->state);
        $this->assertTrue($delivery->dispatch_at->isFuture());
        $this->withoutVite()->get(route('admin.mail-center.outbox.scheduled'))
            ->assertInertia(fn (Assert $page) => $page->has('deliveries.data', 0));
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(1);

        $this->travel(3)->minutes();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(1);
        $this->travel(2)->minutes();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->assertSame('deferred', $delivery->refresh()->state);
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(2);
    }

    public function test_fresh_review_preserves_retry_after_when_the_automatic_retry_budget_is_exhausted(): void
    {
        Http::fake([self::GMAIL_SEND => Http::sequence()->push([], 429, ['Retry-After' => '1800'])->push(['id' => 'accepted'])]);
        [$owner, $draft, $identity] = $this->fixtures('google');
        $this->actingAs($owner);
        $queue = route('admin.mail-center.outbox.queue', $draft);
        $this->post($queue, $this->confirmation($draft, $identity))->assertSessionHasNoErrors();
        $delivery = MailDelivery::query()->sole();
        $delivery->update(['attempts' => 3]);

        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->assertSame('failed', $delivery->refresh()->state);
        $this->assertSame(4, $delivery->attempts);
        $retryAt = $delivery->dispatch_at;
        $this->assertTrue($retryAt->isFuture());

        $this->post($queue, $this->confirmation($draft, $identity))->assertSessionHasNoErrors();
        $this->assertSame('queued', $delivery->refresh()->state);
        $this->assertTrue($retryAt->equalTo($delivery->dispatch_at));
        $this->delete(route('admin.mail-center.outbox.cancel', $delivery))->assertRedirect();
        $this->post($queue, $this->confirmation($draft, $identity))->assertSessionHasNoErrors();
        $this->assertTrue($retryAt->equalTo($delivery->refresh()->dispatch_at));

        $this->travel(29)->minutes();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        Http::assertSentCount(1);

        $this->travel(2)->minutes();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->assertSame('accepted', $delivery->refresh()->state);
        Http::assertSentCount(2);
    }

    public function test_a_recipient_excluded_after_queueing_is_never_sent_to_the_provider(): void
    {
        Http::fake();
        [$owner, $draft, $identity] = $this->fixtures('google');
        $queue = route('admin.mail-center.outbox.queue', $draft);
        $this->actingAs($owner);
        $data = $this->confirmation($draft, $identity);
        $this->post($queue, $data)->assertSessionHasNoErrors();
        MailLibraryItem::query()->create([
            'user_id' => $owner->id,
            'kind' => 'contacts',
            'fingerprint' => MailLibraryItem::emailFingerprint('recipient@example.test'),
            'entry' => ['mail_contact_email' => 'recipient@example.test'],
            'suppressed' => true,
        ]);
        $this->postJson($queue, $data)->assertUnprocessable()->assertJsonValidationErrors('confirm_delivery');
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->assertSame('failed', MailDelivery::query()->sole()->state);
        Http::assertNothingSent();
    }

    public function test_delivery_requires_the_reviewed_draft_identity_and_attachments(): void
    {
        [$owner, $draft, $identity] = $this->fixtures('google');
        $this->actingAs($owner);
        $queue = route('admin.mail-center.outbox.queue', $draft);
        $this->postJson($queue, ['identity' => $identity->id, 'confirm_delivery' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('delivery_token');

        $data = $this->confirmation($draft, $identity);
        $draft->update(['body' => 'Edited in another tab']);
        $this->post($queue, $data)->assertRedirect(route('admin.mail-center.privacy', ['draft' => $draft, 'identity' => $identity->id]))
            ->assertSessionHasErrors('confirm_delivery');
        $this->postJson($queue, $data)->assertUnprocessable()->assertJsonValidationErrors('confirm_delivery');

        $data = $this->confirmation($draft, $identity);
        $identity->update(['signature' => 'Updated signature']);
        $this->postJson($queue, $data)->assertUnprocessable()->assertJsonValidationErrors('confirm_delivery');

        $data = $this->confirmation($draft, $identity);
        $draft->attachments()->delete();
        $this->postJson($queue, $data)->assertUnprocessable()->assertJsonValidationErrors('confirm_delivery');
        $this->assertDatabaseCount('mail_deliveries', 0);

        $this->post($queue, $this->confirmation($draft, $identity))->assertSessionHasNoErrors();
        $message = MailDelivery::query()->sole()->message;
        $this->assertSame("Edited in another tab\n\nUpdated signature", $message['body']);
        $this->assertSame([], $message['attachments']);
        Http::assertNothingSent();
    }

    public function test_a_confirmed_rejection_can_be_requeued_only_from_a_new_review(): void
    {
        Http::fake([self::GMAIL_SEND => Http::sequence()->push([], 403)->push(['id' => 'accepted'])]);
        [$owner, $draft, $identity] = $this->fixtures('google');
        $this->actingAs($owner);
        $queue = route('admin.mail-center.outbox.queue', $draft);
        $original = $this->confirmation($draft, $identity);
        $this->post($queue, $original)->assertSessionHasNoErrors();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $delivery = MailDelivery::query()->sole();
        $this->assertSame('failed', $delivery->state);
        $this->assertTrue($delivery->canRequeue());

        $this->get(route('admin.mail-center.outbox.index'))->assertInertia(fn (Assert $page) => $page
            ->where('deliveries.data.0.reviewUrl', route('admin.mail-center.privacy', $draft, false)));
        $this->postJson($queue, $original)->assertUnprocessable()->assertJsonValidationErrors('confirm_delivery');
        $fresh = $this->confirmation($draft, $identity);
        $draft->update(['body' => 'Corrected after provider rejection']);
        $this->postJson($queue, $fresh)->assertUnprocessable()->assertJsonValidationErrors('confirm_delivery');
        $this->post($queue, $this->confirmation($draft, $identity))->assertSessionHasNoErrors();
        $this->assertSame('queued', $delivery->refresh()->state);
        $this->assertSame('Corrected after provider rejection'."\n\n".'Personal signature', $delivery->message['body']);
        Http::assertSentCount(1);

        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->assertSame('accepted', $delivery->refresh()->state);
        Http::assertSentCount(2);
    }

    public function test_timeout_response_is_ambiguous_and_an_interleaved_worker_cannot_resend(): void
    {
        $calls = 0;
        Http::fake([self::GMAIL_SEND => function () use (&$calls) {
            $this->assertSame(1, ++$calls);
            app(DispatchOutbox::class)();

            return Http::response([], 408);
        }]);
        [$owner, $draft, $identity] = $this->fixtures('google');
        $this->actingAs($owner);
        $queue = route('admin.mail-center.outbox.queue', $draft);
        $original = $this->confirmation($draft, $identity);
        $this->post($queue, $original)->assertSessionHasNoErrors();

        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $delivery = MailDelivery::query()->sole();
        $this->assertSame('deferred', $delivery->state);
        $this->get(route('admin.mail-center.privacy', $draft))->assertInertia(fn (Assert $page) => $page->where('deliveryToken', null));
        $this->get(route('admin.mail-center.outbox.index'))->assertInertia(fn (Assert $page) => $page->where('deliveries.data.0.reviewUrl', null));

        $this->post($queue, $original)->assertRedirect(route('admin.mail-center.outbox.index'));
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->assertSame('deferred', $delivery->refresh()->state);
        Http::assertSentCount(1);
    }

    public function test_network_failure_defers_the_delivery_without_claiming_it_again(): void
    {
        $calls = 0;
        Http::fake([self::GRAPH_SEND => function () use (&$calls) {
            $calls++;

            throw new ConnectionException('Simulated network timeout');
        }]);
        [$owner, $draft, $identity] = $this->fixtures('microsoft');
        $this->actingAs($owner);
        $this->post(route('admin.mail-center.outbox.queue', $draft), $this->confirmation($draft, $identity))
            ->assertSessionHasNoErrors();

        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->travel(6)->hours();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $delivery = MailDelivery::query()->sole();

        $this->assertSame(1, $calls);
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame('deferred', $delivery->state);
        $this->assertFalse($delivery->canRequeue());
    }

    public function test_legacy_failed_delivery_requires_provider_review_before_resending(): void
    {
        [$owner, $draft, $identity] = $this->fixtures('microsoft');
        $this->actingAs($owner);
        $queue = route('admin.mail-center.outbox.queue', $draft);
        $original = $this->confirmation($draft, $identity);
        $this->post($queue, $original)->assertSessionHasNoErrors();
        $delivery = MailDelivery::query()->sole();
        $delivery->update(['state' => 'failed']);

        $this->get(route('admin.mail-center.privacy', $draft))->assertInertia(fn (Assert $page) => $page->where('deliveryToken', null));
        $this->post($queue, $original)->assertRedirect(route('admin.mail-center.outbox.index'));
        $this->assertSame('failed', $delivery->refresh()->state);
    }

    public function test_changing_the_linked_sender_requires_a_preview_under_the_selected_mailbox(): void
    {
        Http::fake([self::GRAPH_SEND => Http::response(status: 202)]);
        [$owner, $draft, $original] = $this->fixtures('google');
        $secondMailbox = MailAccount::query()->create([
            'user_id' => $owner->id,
            'provider' => 'microsoft',
            'remote_id_hash' => hash('sha256', 'secondary-delivery-fixture'),
            'address' => 'second-sender@example.test',
            'credentials' => ['access_token' => 'second-fixture-oauth'],
            'access_expires_at' => now()->addHour(),
        ]);
        $selected = MailIdentity::query()->create([
            'mail_account_id' => $secondMailbox->id,
            'label' => 'Work mailbox',
            'signature' => 'Work signature',
            'locale' => 'en',
            'active' => true,
        ]);
        $this->actingAs($owner);
        $queue = route('admin.mail-center.outbox.queue', $draft);
        $mismatched = array_replace($this->confirmation($draft, $original), ['identity' => $selected->id]);
        $this->postJson($queue, $mismatched)->assertUnprocessable()->assertJsonValidationErrors('confirm_delivery');
        $this->assertDatabaseCount('mail_deliveries', 0);

        $this->post($queue, $this->confirmation($draft, $selected))->assertSessionHasNoErrors();
        $selected->update(['signature' => 'Unapproved newer signature']);
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->assertSame($secondMailbox->id, MailDelivery::query()->sole()->mail_account_id);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === self::GRAPH_SEND
            && $request->hasHeader('Authorization', 'Bearer second-fixture-oauth')
            && $request['message']['from']['emailAddress']['address'] === 'second-sender@example.test'
            && $request['message']['body']['content'] === "Research invitation\n\nWork signature");
    }

    public function test_interrupted_delivery_becomes_deferred_without_resending(): void
    {
        Http::fake();
        [$owner, $draft, $identity] = $this->fixtures('google');
        $this->actingAs($owner);
        $this->post(route('admin.mail-center.outbox.queue', $draft), $this->confirmation($draft, $identity))
            ->assertSessionHasNoErrors();
        $delivery = MailDelivery::query()->sole();
        DB::table('mail_deliveries')->where('id', $delivery->id)->update([
            'state' => 'sending',
            'updated_at' => now()->subMinutes(29),
        ]);

        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->assertSame('sending', $delivery->refresh()->state);
        $this->travel(2)->minutes();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->assertSame('deferred', $delivery->refresh()->state);
        $this->assertSame(1, $delivery->attempts);
        Http::assertNothingSent();
    }

    public function test_late_result_does_not_overwrite_recovered_state(): void
    {
        [$owner, $draft, $identity] = $this->fixtures('google');
        $this->actingAs($owner);
        $this->post(route('admin.mail-center.outbox.queue', $draft), $this->confirmation($draft, $identity))
            ->assertSessionHasNoErrors();
        $delivery = MailDelivery::query()->sole();
        Http::fake([self::GMAIL_SEND => function () use ($delivery) {
            DB::table('mail_deliveries')->where('id', $delivery->id)->update(['state' => 'deferred', 'attempts' => 1]);

            return Http::response(['id' => 'accepted']);
        }]);

        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->artisan('mail-center:dispatch')->assertSuccessful();
        $this->assertSame('deferred', $delivery->refresh()->state);
        $this->assertSame(1, $delivery->attempts);
        Http::assertSentCount(1);
    }

    private function confirmation(MailDraft $draft, MailIdentity $identity): array
    {
        $preview = $this->withoutVite()->get(route('admin.mail-center.privacy', ['draft' => $draft, 'identity' => $identity->id]));
        $preview->assertOk();

        return [
            'identity' => $identity->id,
            'confirm_delivery' => true,
            'delivery_token' => $preview->inertiaProps('deliveryToken'),
        ];
    }

    private function fixtures(string $provider): array
    {
        $owner = User::query()->create([
            'name' => 'Delivery fixture',
            'email' => 'owner-delivery@example.test',
            'email_verified_at' => now(),
            'password' => 'disposable-delivery-password',
            'role' => 'owner',
            'is_admin' => true,
        ]);
        $mailbox = MailAccount::query()->create([
            'user_id' => $owner->id,
            'provider' => $provider,
            'remote_id_hash' => hash('sha256', 'delivery-fixture'),
            'address' => 'independent@example.test',
            'credentials' => ['access_token' => 'fixture-oauth'],
            'access_expires_at' => now()->addHour(),
        ]);
        $identity = MailIdentity::query()->create([
            'mail_account_id' => $mailbox->id,
            'label' => 'Personal',
            'display_name' => 'Independent Researcher',
            'signature' => 'Personal signature',
            'locale' => 'en',
            'active' => true,
        ]);
        $draft = new MailDraft([
            'recipients' => ['recipient@example.test'],
            'recipient_groups' => ['cc' => ['cc@example.test'], 'bcc' => ['private-copy@example.test']],
            'subject' => 'Private delivery',
            'body' => 'Research invitation',
        ]);
        $draft->user_id = $owner->id;
        $draft->save();

        $draft->attachments()->create([
            'name' => 'notes.txt',
            'media_type' => 'text/plain',
            'size' => strlen('A note'),
            'contents' => base64_encode('A note'),
        ]);

        return [$owner, $draft, $identity];
    }
}
