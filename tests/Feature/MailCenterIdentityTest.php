<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MailAccount;
use App\Models\MailDraft;
use App\Models\MailIdentity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
