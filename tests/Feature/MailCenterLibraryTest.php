<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MailLibraryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MailCenterLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_contacts_are_unique_encrypted_scoped_and_can_suppress_delivery(): void
    {
        $this->withoutVite();
        $owner = $this->owner('one');
        $other = $this->owner('two');
        $url = route('admin.mail-center.library.store', 'contacts');
        $data = [
            'title' => 'Contact name',
            'mail_contact_email' => 'contact@example.test',
            'group' => 'Research',
            'tags' => 'project,review',
            'mail_contact_notes' => 'A private note',
            'excluded' => false,
            'consent' => 'withdrawn',
        ];
        $this->actingAs($owner)->post($url, $data)->assertRedirect();
        $this->postJson($url, ['mail_contact_email' => 'CONTACT@example.test'] + $data)->assertUnprocessable()->assertJsonValidationErrors('mail_contact_email');
        $item = MailLibraryItem::query()->sole();
        $this->assertTrue(MailLibraryItem::anySuppressed($owner->id, ['CONTACT@example.test']));
        $this->assertFalse(MailLibraryItem::anySuppressed($other->id, ['contact@example.test']));
        $this->assertStringNotContainsString($data['mail_contact_notes'], DB::table('mail_library_items')->value('entry'));

        $update = route('admin.mail-center.library.update', ['contacts', $item]);
        $this->actingAs($other)->putJson($update, $data)->assertNotFound();
        $this->get(route('admin.mail-center.library.index', 'contacts'))->assertInertia(fn (Assert $page) => $page->has('items.data', 0));
        $this->actingAs($owner)->put($update, ['consent' => 'confirmed'] + $data)->assertRedirect();
        $this->assertFalse(MailLibraryItem::anySuppressed($owner->id, ['CONTACT@example.test']));
    }

    public function test_only_owners_see_their_templates_in_the_draft_editor(): void
    {
        $this->withoutVite();
        $owner = $this->owner('one');
        $other = $this->owner('two');
        $url = route('admin.mail-center.library.store', 'templates');
        $data = [
            'title' => 'Review request',
            'mail_subject' => 'Manuscript reviewer',
            'mail_body' => 'Would you review this research?',
            'locale' => 'en',
            'category' => 'scientific',
        ];

        $this->actingAs($owner)->post($url, $data)->assertRedirect();
        $drafts = route('admin.mail-center.index');
        $this->get($drafts)->assertInertia(fn (Assert $page) => $page
            ->where('templates.0.title', $data['title'])
            ->where('templates.0.subject', $data['mail_subject'])
            ->where('templates.0.body', $data['mail_body']));
        $this->actingAs($other)->get($drafts)->assertInertia(fn (Assert $page) => $page->has('templates', 0));
        $item = MailLibraryItem::query()->sole();
        $delete = route('admin.mail-center.library.destroy', ['templates', $item]);
        $this->deleteJson($delete)->assertNotFound();
        $this->actingAs($owner)->delete($delete)->assertRedirect();
        $this->assertModelMissing($item);
    }

    public function test_csv_round_trip_skips_duplicates_and_escapes_spreadsheet_formulas(): void
    {
        $owner = $this->owner('one');
        $headers = "name,email,group,tags,notes,excluded,consent\n";
        $row = "=QA,qa@example.test,Lab,,Review,1,withdrawn\n";
        $url = route('admin.mail-center.library.contacts.import');
        $this->actingAs($owner)->post($url, ['csv' => UploadedFile::fake()->createWithContent('contacts.csv', $headers.$row.$row)])
            ->assertSessionHas('mail.library.imported', 1)
            ->assertSessionHas('mail.library.skipped', 1);
        $this->assertTrue(MailLibraryItem::anySuppressed($owner->id, ['QA@example.test']));
        $download = $this->get(route('admin.mail-center.library.contacts.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=QA,qa@example.test", $download);
        $other = $this->owner('two');
        $this->actingAs($other)->post($url, ['csv' => UploadedFile::fake()->createWithContent('contacts.csv', $download)])
            ->assertSessionHas('mail.library.imported', 1);
        $this->assertSame('=QA', MailLibraryItem::forOwner($other->id, 'contacts')->sole()->entry['title']);
        $this->post($url, ['csv' => UploadedFile::fake()->createWithContent('bad.csv', $headers."broken\n")])->assertSessionHasErrors('csv');
        $this->assertDatabaseCount('mail_library_items', 2);
    }

    private function owner(string $name): User
    {
        return User::query()->create([
            'name' => 'Library fixture',
            'email' => $name.'-library@example.test',
            'email_verified_at' => now(),
            'password' => 'fixture-library-password',
            'role' => 'owner',
            'is_admin' => true,
        ]);
    }
}
