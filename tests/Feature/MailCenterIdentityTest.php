<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\MailCenter\Delivery\ProviderSender;
use App\Models\MailAccount;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use App\Models\MailIdentity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MailCenterIdentityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_identity_accepts_only_account_addresses_linked_by_the_owner(): void
    {
        $owner = $this->owner('one');
        $other = $this->owner('two');
        $from = $this->account($owner, 'personal@example.test');
        $reply = $this->account($owner, 'reply@example.test');
        $foreign = $this->account($other, 'foreign@example.test');
        $url = route('admin.mail-center.identities.store');
        $data = $this->identityData($from, $reply);
        $this->actingAs($owner)->postJson($url, ['mail_account_id' => $foreign->id, 'reply_account_id' => $foreign->id] + $data)
            ->assertUnprocessable()->assertJsonValidationErrors(['mail_account_id', 'reply_account_id']);
        $this->postJson($url, ['display_name' => "A\r\nBcc: third@example.test"] + $data)
            ->assertUnprocessable()->assertJsonValidationErrors('display_name');
        $this->post($url, ['address' => 'forged@example.test'] + $data)->assertRedirect();

        $identity = MailIdentity::query()->sole();
        $this->assertSame('personal@example.test', $identity->mailbox->address);
        $this->assertSame('reply@example.test', $identity->replyMailbox->address);
        $this->assertStringNotContainsString($data['mail_signature'], DB::table('mail_identities')->value('signature'));
        $update = route('admin.mail-center.identities.update', $identity);
        $delete = route('admin.mail-center.identities.destroy', $identity);
        $this->actingAs($other)->putJson($update, $data)->assertNotFound();
        $this->deleteJson($delete)->assertNotFound();
        $this->actingAs($owner)->put($update, ['active' => false] + $data)->assertRedirect();
        $this->assertFalse($identity->refresh()->active);
        $this->delete($delete)->assertRedirect();
        $this->assertModelMissing($identity);
    }

    public function test_preview_uses_selected_independent_identity_and_flags_only_observed_references(): void
    {
        $owner = $this->owner('one');
        $from = $this->account($owner, 'personal@example.test');
        $reply = $this->account($owner, 'reply@example.test');
        $this->actingAs($owner)->post(route('admin.mail-center.identities.store'), $this->identityData($from, $reply))->assertRedirect();
        $identity = MailIdentity::query()->sole();
        $draft = new MailDraft([
            'recipients' => ['recipient@example.test'],
            'subject' => 'Research discussion',
            'body' => 'Read https://example.test/research',
        ]);
        $draft->user_id = $owner->id;
        $draft->save();

        $url = route('admin.mail-center.privacy', ['draft' => $draft, 'identity' => $identity->id]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->component('admin/mail-center/privacy')
            ->where('preview.from', 'personal@example.test')
            ->where('preview.replyTo', 'reply@example.test')
            ->where('preview.signature', 'Personal signature')
            ->where('preview.links', ['https://example.test/research'])
            ->where('preview.flags.platformReference', false)
            ->where('preview.flags.credentials', false)
            ->where('preview.flags.identifiers', false)
            ->where('preview.body', 'Read https://example.test/research')
            ->where('preview.imageSources', []));

        $draft->update(['body' => implode("\n", [
            'https://nexvary.com password: review-this-value',
            'رقم جواز السفر: A12345',
            '<img src="https://example.test/pixel">',
            'https://example.test/public-photo.webp?size=24',
        ])]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('preview.flags.platformReference', true)
            ->where('preview.flags.credentials', true)
            ->where('preview.flags.identifiers', true)
            ->where('preview.imageSources', ['https://example.test/pixel', 'https://example.test/public-photo.webp?size=24']))
            ->assertDontSee('review-this-value')
            ->assertDontSee('A12345');
        $this->assertStringContainsString('review-this-value', $draft->fresh()->body);
        $this->actingAs($this->owner('two'))->get($url)->assertNotFound();
    }

    public function test_standalone_inspector_masks_attachment_names_and_warns_about_another_linked_account(): void
    {
        config(['nexvary.edition' => 'mail-center', 'mail-center.privacy_inspector' => true]);
        $owner = $this->owner('inspector');
        $from = $this->account($owner, 'personal@example.test');
        $reply = $this->account($owner, 'reply@example.test');
        $alternate = $this->account($owner, 'alternate@example.test');
        $other = $this->account($this->owner('other'), 'foreign@example.test');
        $this->actingAs($owner)->post(route('admin.mail-center.identities.store'), $this->identityData($from, $reply))->assertRedirect();
        $draft = new MailDraft(['subject' => 'Research', 'body' => $reply->address.' '.$other->address]);
        $draft->user_id = $owner->id;
        $draft->save();

        $identity = MailIdentity::query()->sole();
        $this->get(route('admin.mail-center.drafts.edit', $draft))->assertInertia(fn (Assert $page) => $page
            ->has('reviewIdentities', 1)
            ->where('reviewIdentities.0.id', $identity->id)
            ->where('reviewIdentities.0.address', $from->address)
            ->missing('reviewIdentities.0.signature'));
        $url = route('admin.mail-center.privacy', ['draft' => $draft, 'identity' => $identity->id]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('otherAccountReference', false));

        $draft->update(['body' => 'Contact '.strtoupper($alternate->address).'.']);
        $file = $draft->attachments()->create([
            'name' => 'password=private-fixture.pdf',
            'media_type' => 'application/pdf',
            'size' => 42,
            'contents' => 'Fixture contents',
        ]);

        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('otherAccountReference', true)
            ->where('attachmentInfo.0.name', 'password=••••')
            ->where('attachmentWarnings.0', $file->id)
            ->missing('attachmentInfo.0.contents'))
            ->assertDontSee('private-fixture');
        $this->assertSame('password=private-fixture.pdf', $file->fresh()->name);

        config(['mail-center.privacy_inspector' => false]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('otherAccountReference', false)
            ->has('attachmentWarnings', 0)
            ->where('preview.from', $from->address));
    }

    public function test_png_metadata_is_disclosed_by_category_and_cleaned_only_in_a_separate_copy(): void
    {
        $this->withoutVite();
        config(['nexvary.edition' => 'mail-center', 'mail-center.privacy_inspector' => true]);
        $owner = $this->owner('png');
        $draft = MailDraft::query()->forceCreate(['user_id' => $owner->id, 'subject' => 'Image review']);
        $png = file_get_contents(base_path('tests/Fixtures/mail-privacy.png'));
        $file = $draft->attachments()->create([
            'name' => 'image.png',
            'media_type' => 'image/png',
            'size' => strlen($png),
            'contents' => base64_encode($png),
        ]);
        $review = route('admin.mail-center.privacy', $draft);
        $copy = route('admin.mail-center.privacy.png-copy', [$draft, $file], false);
        $this->actingAs($owner)->get($review)->assertInertia(fn (Assert $page) => $page
            ->where('attachmentInfo.0.metadata.blocks', ['text', 'time'])
            ->where('attachmentInfo.0.metadata.copyUrl', $copy)
            ->missing('attachmentInfo.0.contents'))
            ->assertDontSee('synthetic-private-author');
        $this->get($copy)->assertMethodNotAllowed();
        $this->postJson($copy, ['confirm_clean_copy' => false])->assertUnprocessable();
        $this->actingAs($this->owner('other'))->post($copy, ['confirm_clean_copy' => true])->assertNotFound();
        $response = $this->actingAs($owner)->post($copy, ['confirm_clean_copy' => true]);
        $response->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="metadata-cleaned.png"')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
        $cleaned = $response->getContent();
        $this->assertStringNotContainsString('synthetic-private-author', $cleaned);
        $this->assertStringNotContainsString('tIME', $cleaned);
        $this->assertSame(getimagesizefromstring($png), getimagesizefromstring($cleaned));
        $this->assertSame(base64_encode($png), $file->fresh()->contents);
        $this->assertDatabaseCount('mail_attachments', 1);

        $file->update(['contents' => base64_encode($png.'trailing fixture data')]);
        $this->post($copy, ['confirm_clean_copy' => true])->assertUnprocessable();
        $this->get($review)->assertInertia(fn (Assert $page) => $page
            ->where('attachmentInfo.0.metadata.readable', false)->where('attachmentInfo.0.metadata.copyUrl', null));
        config(['mail-center.privacy_inspector' => false]);
        $this->post($copy, ['confirm_clean_copy' => true])->assertNotFound();
        $this->get($review)->assertInertia(fn (Assert $page) => $page->missing('attachmentInfo.0.metadata'));
        config(['nexvary.edition' => 'website', 'mail-center.privacy_inspector' => true]);
        $this->post($copy, ['confirm_clean_copy' => true])->assertNotFound();
    }

    public function test_mailbox_default_identity_is_independent_and_never_overrides_an_explicit_review(): void
    {
        $this->withoutVite();
        config(['nexvary.edition' => 'mail-center', 'mail-center.privacy_inspector' => true]);
        $owner = $this->owner('defaults');
        $other = $this->owner('foreign');
        $first = $this->account($owner, 'first@example.test');
        $second = $this->account($owner, 'second@example.test');
        $draft = MailDraft::query()->forceCreate(['user_id' => $owner->id, 'subject' => 'Default fixture']);
        $identity = fn (MailAccount $mailbox, string $label): MailIdentity => MailIdentity::query()->create([
            'mail_account_id' => $mailbox->id,
            'active' => true,
            'locale' => 'en',
            'label' => $label,
        ]);
        $firstOriginal = $identity($first, 'First original');
        $firstPreferred = $identity($first, 'First preferred');
        $secondOriginal = $identity($second, 'Second original');
        $secondPreferred = $identity($second, 'Second preferred');
        $url = fn (MailIdentity $sender): string => route('admin.mail-center.identities.default', $sender);
        $preview = route('admin.mail-center.privacy', $draft);

        $this->actingAs($other)->putJson($url($firstPreferred), ['preferred' => true])->assertNotFound();
        $this->actingAs($owner)->put($url($firstPreferred), ['preferred' => true])->assertRedirect();
        $this->put($url($secondPreferred), ['preferred' => true])->assertRedirect();
        $this->put($url($firstOriginal), ['preferred' => false])->assertRedirect();

        DB::table('mail_account_preferences')->insert(['user_id' => $owner->id, 'mail_account_id' => $first->id]);
        $this->get($preview)->assertInertia(fn (Assert $page) => $page
            ->where('selected', $firstPreferred->id)->where('preview.from', $first->address));
        $this->get($preview.'?identity='.$firstOriginal->id)->assertInertia(fn (Assert $page) => $page->where('selected', $firstOriginal->id));
        $draft->update(['reply_context' => ['accountId' => $second->id]]);
        $this->get($preview)->assertInertia(fn (Assert $page) => $page
            ->where('selected', $secondPreferred->id)->where('preview.from', $second->address));
        $secondPreferred->update(['active' => false]);
        $this->putJson($url($secondPreferred), ['preferred' => true])->assertNotFound();
        $this->get($preview)->assertInertia(fn (Assert $page) => $page->where('selected', $secondOriginal->id));
        config(['mail-center.privacy_inspector' => false]);
        $this->put($url($firstPreferred), ['preferred' => false])->assertNotFound();
        $draft->update(['reply_context' => null]);
        $this->get($preview)->assertInertia(fn (Assert $page) => $page->where('selected', $firstOriginal->id));
    }

    public function test_gmail_alias_is_confirmed_before_save_and_again_before_send(): void
    {
        config(['nexvary.edition' => 'mail-center', 'mail-center.privacy_inspector' => true]);
        $this->artisan('migrate', ['--path' => ['app/MailCenter/Database/Migrations/2026_12_01_071000_add_sender_alias_to_mail_identities.php']])->assertSuccessful();
        $owner = $this->owner('alias');
        $mailbox = $this->account($owner, 'main@example.test');
        $mailbox->forceFill(['access_expires_at' => now()->addHour()])->save();
        $alias = 'approved@example.test';
        $settings = 'https://gmail.googleapis.com/gmail/v1/users/me/settings/sendAs';
        $send = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send';
        Http::preventStrayRequests();
        Http::fake([
            $settings => Http::sequence()
                ->push(['sendAs' => [['sendAsEmail' => $alias, 'verificationStatus' => 'pending']]])
                ->push(['sendAs' => [['sendAsEmail' => $alias, 'verificationStatus' => 'accepted']]])
                ->push(['sendAs' => [['sendAsEmail' => $alias, 'verificationStatus' => 'accepted']]])
                ->push(['sendAs' => []]),
            $send => Http::response(['id' => 'accepted']),
        ]);
        $url = route('admin.mail-center.identities.store');
        $data = ['sender_alias' => $alias] + $this->identityData($mailbox, $mailbox);
        $this->actingAs($owner)->postJson($url, $data)->assertUnprocessable();
        $this->post($url, $data)->assertRedirect();
        $this->assertSame($alias, MailIdentity::query()->sole()->senderAddress());
        $this->assertStringNotContainsString($alias, DB::table('mail_identities')->value('sender_alias'));

        $delivery = new MailDelivery(['message' => [
            'from' => $alias, 'to' => ['reader@example.test'], 'replyTo' => null, 'name' => null,
            'subject' => 'Alias', 'body' => 'Content', 'attachments' => [],
        ]]);
        $delivery->setRelation('mailbox', $mailbox->fresh());
        $sender = app(ProviderSender::class);
        $this->assertSame('accepted', $sender->send($delivery)->state->value);
        $this->assertSame('failed', $sender->send($delivery)->state->value);
        $this->assertSame(1, Http::recorded(fn ($request) => $request->url() === $send)->count());
    }

    private function owner(string $label): User
    {
        return User::query()->create([
            'name' => 'Identity fixture',
            'email' => $label.'-identity@example.test',
            'email_verified_at' => now(),
            'password' => 'local-identity-test-password',
            'role' => 'owner',
            'is_admin' => true,
        ]);
    }

    private function account(User $owner, string $address): MailAccount
    {
        return MailAccount::query()->create([
            'user_id' => $owner->id,
            'provider' => 'google',
            'remote_id_hash' => hash('sha256', $address),
            'address' => $address,
            'credentials' => ['access_token' => 'oauth-fixture'],
        ]);
    }

    private function identityData(MailAccount $from, MailAccount $reply): array
    {
        return [
            'label' => 'Research',
            'mail_account_id' => $from->id,
            'reply_account_id' => $reply->id,
            'display_name' => 'Independent Researcher',
            'mail_signature' => 'Personal signature',
            'locale' => 'en',
            'active' => true,
        ];
    }
}
