<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MailDraft;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MailCenterDraftTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_owner_can_save_edit_and_delete_an_encrypted_draft(): void
    {
        $owner = $this->user('owner');
        $body = "  Private correspondence\n";
        $data = [
            'mail_recipients' => ['recipient@example.test'],
            'mail_cc' => ['cc@example.test'],
            'mail_bcc' => ['private-bcc@example.test'],
            'mail_subject' => 'Private subject',
            'mail_body' => $body,
            'user_id' => $owner->id + 1,
        ];

        $this->actingAs($owner)
            ->post(route('admin.mail-center.drafts.store'), $data)
            ->assertRedirect();

        $draft = MailDraft::query()->sole();
        $this->assertSame($owner->id, $draft->user_id);
        $this->assertSame($body, $draft->body);
        $this->assertSame(MailDraft::PLAIN_TEXT, $draft->body_format);
        $raw = DB::table('mail_drafts')->where('id', $draft->id)->first();
        $this->assertStringNotContainsString(trim($body), $raw->body);
        $this->assertStringNotContainsString($data['mail_subject'], $raw->subject);
        $this->assertStringNotContainsString($data['mail_bcc'][0], $raw->recipient_groups);
        $this->assertStringNotContainsString($data['mail_recipients'][0], $raw->recipients);

        $this->get(route('admin.mail-center.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/mail-center/drafts')
                ->where('draft', null)
                ->where('drafts.data.0.subject', $data['mail_subject'])
                ->missing('drafts.data.0.body')
                ->missing('drafts.data.0.recipients'));

        $this->get(route('admin.mail-center.drafts.edit', $draft))
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/mail-center/drafts')
                ->where('draft.recipients', $data['mail_recipients'])
                ->where('draft.recipient_groups.cc', $data['mail_cc'])
                ->where('draft.recipient_groups.bcc', $data['mail_bcc'])
                ->where('draft.body', $body));

        $this->put(route('admin.mail-center.drafts.update', $draft), ['mail_body' => 'Revised text'] + $data)
            ->assertRedirect(route('admin.mail-center.drafts.edit', $draft));
        $this->assertSame('Revised text', $draft->refresh()->body);

        $this->delete(route('admin.mail-center.drafts.destroy', $draft))
            ->assertRedirect(route('admin.mail-center.index'));
        $this->assertModelMissing($draft);
    }

    public function test_owner_can_save_a_formatted_draft_and_legacy_edits_keep_its_format(): void
    {
        $editor = $this->actingAs($this->user('owner'));
        $data = ['mail_recipients' => [], 'mail_subject' => 'Formatting', 'mail_body' => '**Private**'];
        $editor->postJson(route('admin.mail-center.drafts.store'), $data + ['mail_body_format' => 'arbitrary'])
            ->assertUnprocessable()->assertJsonValidationErrors('mail_body_format');
        $editor->post(route('admin.mail-center.drafts.store'), $data + ['mail_body_format' => MailDraft::FORMATTED])
            ->assertRedirect();
        $draft = MailDraft::query()->sole();
        $editor->put(route('admin.mail-center.drafts.update', $draft), $data)->assertRedirect();
        $editor->get(route('admin.mail-center.drafts.edit', $draft))->assertInertia(fn (Assert $page) => $page
            ->where('draft.body_format', MailDraft::FORMATTED)
            ->where('draft.body', '**Private**'));
        $this->assertStringNotContainsString('Private', DB::table('mail_drafts')->value('body'));
    }

    public function test_rich_drafts_only_store_allowed_markup_and_canonical_attributes(): void
    {
        $data = [
            'mail_recipients' => ['recipient@example.test'],
            'mail_subject' => 'Formatting',
            'mail_body_format' => MailDraft::RICH_TEXT,
            'mail_body' => '<p id="local" style="text-align: center; background: url(https://example.test/pixel)"><b>رسالة</b> <u>Underlined</u> <a href="https://example.test/brief" title="Discarded">Link</a><img src="https://example.test/image" alt="Description"> <a href="data:text/plain,label">Unlinked</a></p>',
        ];
        $this->actingAs($this->user('owner'))->post(route('admin.mail-center.drafts.store'), $data)->assertSessionHasNoErrors();
        $draft = MailDraft::query()->sole();
        $safe = '<p dir="auto" data-mail-alignment="center"><strong>رسالة</strong> <u>Underlined</u> <a href="https://example.test/brief">Link</a>Description Unlinked</p>';
        $this->assertSame($safe, $draft->body);
        $this->assertStringNotContainsString('Underlined', DB::table('mail_drafts')->value('body'));
        $this->get(route('admin.mail-center.drafts.edit', $draft))->assertInertia(fn (Assert $page) => $page
            ->where('draft.body_format', MailDraft::RICH_TEXT)
            ->where('draft.body', $safe));
        $this->put(route('admin.mail-center.drafts.update', $draft), ['mail_body' => $safe] + $data)->assertSessionHasNoErrors();
        $this->assertSame($safe, $draft->refresh()->body);
    }

    public function test_guests_non_owners_and_other_owners_cannot_access_a_draft(): void
    {
        $draftOwner = $this->user('owner');
        $otherOwner = $this->user('owner');
        $draft = new MailDraft(['subject' => 'Hidden subject']);
        $draft->user_id = $draftOwner->id;
        $draft->save();
        $edit = route('admin.mail-center.drafts.edit', $draft);
        $this->getJson($edit)->assertUnauthorized();
        $this->actingAs($this->user('admin'))->getJson($edit)->assertForbidden();
        $this->actingAs($otherOwner)->getJson($edit)->assertNotFound();
        $this->putJson(route('admin.mail-center.drafts.update', $draft))->assertNotFound();
        $this->deleteJson(route('admin.mail-center.drafts.destroy', $draft))->assertNotFound();
        $this->get(route('admin.mail-center.index'))
            ->assertInertia(fn (Assert $page) => $page->has('drafts.data', 0));
    }

    public function test_invalid_mail_fields_do_not_enter_old_input(): void
    {
        $this->actingAs($this->user('owner'))
            ->from(route('admin.mail-center.index'))
            ->post(route('admin.mail-center.drafts.store'), [
                'mail_recipients' => ['invalid address'],
                'mail_subject' => "Subject\r\nBcc: other@example.test",
                'mail_body' => 'Private content',
            ])
            ->assertRedirect(route('admin.mail-center.index'))
            ->assertSessionHasErrors(['mail_recipients.0', 'mail_subject'])
            ->assertSessionMissing('_old_input.mail_recipients')
            ->assertSessionMissing('_old_input.mail_subject')
            ->assertSessionMissing('_old_input.mail_body');

        $this->postJson(route('admin.mail-center.drafts.store'), [
            'mail_recipients' => ['recipient@example.test'],
            'mail_bcc' => ['RECIPIENT@example.test'],
            'mail_subject' => null,
            'mail_body' => null,
        ])->assertUnprocessable()->assertJsonValidationErrors('mail_recipients');
        $this->assertDatabaseCount('mail_drafts', 0);
    }

    private function user(string $role): User
    {
        return User::query()->create([
            'name' => 'Mail center tester',
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => 'test-password-for-mail-center',
            'role' => $role,
            'is_admin' => true,
        ]);
    }
}
