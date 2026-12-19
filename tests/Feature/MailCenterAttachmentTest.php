<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MailAttachment;
use App\Models\MailDraft;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MailCenterAttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_attachment_is_encrypted_scoped_and_downloads_as_a_file(): void
    {
        $this->withoutVite();
        $owner = $this->user('owner');
        $other = $this->user('other');
        $draft = $this->draft($owner);
        $text = "Private attachment note\n";
        $upload = route('admin.mail-center.attachments.store', $draft);
        $this->actingAs($other)->post($upload, ['file' => UploadedFile::fake()->createWithContent('notes.txt', $text)])->assertNotFound();
        $this->actingAs($owner)->post($upload, ['file' => UploadedFile::fake()->createWithContent('notes.txt', $text)])
            ->assertRedirect(route('admin.mail-center.drafts.edit', $draft));

        $attachment = MailAttachment::query()->sole();
        $this->assertStringNotContainsString(base64_encode($text), DB::table('mail_attachments')->value('contents'));
        $this->assertStringNotContainsString('notes.txt', DB::table('mail_attachments')->value('name'));
        $url = route('admin.mail-center.attachments.show', ['draft' => $draft, 'attachment' => $attachment]);
        $this->get($url)->assertOk()
            ->assertHeader('Content-Type', 'application/octet-stream')
            ->assertHeader('Content-Disposition', 'attachment; filename=notes.txt')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertContent($text);
        $this->get(route('admin.mail-center.drafts.edit', $draft))
            ->assertInertia(fn (Assert $page) => $page->where('attachments.0.name', 'notes.txt')->missing('attachments.0.contents'));
        $this->actingAs($other)->get($url)->assertNotFound();
        $this->delete($url)->assertNotFound();
        $this->actingAs($owner)->delete($url)->assertRedirect();
        $this->assertModelMissing($attachment);
    }

    public function test_mime_detection_rejects_executable_content_and_draft_deletion_removes_files(): void
    {
        $owner = $this->user('owner');
        $draft = $this->draft($owner);
        $upload = route('admin.mail-center.attachments.store', $draft);
        $php = '<?php echo "fixture";';
        $this->actingAs($owner)->postJson($upload, ['file' => UploadedFile::fake()->create('oversize.txt', 2050)])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->post($upload, ['file' => UploadedFile::fake()->createWithContent('photo.png', $php)])
            ->assertSessionHasErrors('file');
        $this->assertDatabaseCount('mail_attachments', 0);
        $this->post($upload, ['file' => UploadedFile::fake()->createWithContent('document.txt', "Test note\n")])->assertRedirect();
        $this->assertDatabaseCount('mail_attachments', 1);
        $this->delete(route('admin.mail-center.drafts.destroy', $draft))->assertRedirect();
        $this->assertDatabaseCount('mail_attachments', 0);
    }

    private function user(string $name): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => $name.'-file@example.test',
            'email_verified_at' => now(),
            'password' => 'disposable-file-password',
            'role' => 'owner',
            'is_admin' => true,
        ]);
    }

    private function draft(User $owner): MailDraft
    {
        $draft = new MailDraft(['subject' => 'File test']);
        $draft->user_id = $owner->id;
        $draft->save();

        return $draft;
    }
}
