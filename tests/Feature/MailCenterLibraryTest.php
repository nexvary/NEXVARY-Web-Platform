<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\MailCenter\Composition\FormattedBody;
use App\MailCenter\Composition\ProfessionalTemplates;
use App\MailCenter\Composition\TemplateDesign;
use App\Models\MailDraft;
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

    public function test_professional_catalog_is_bilingual_and_favorites_are_owner_scoped(): void
    {
        $this->withoutVite();
        config(['nexvary.edition' => 'mail-center', 'mail-center.rich_templates' => true]);
        $owner = $this->owner('one');
        $other = $this->owner('two');
        $library = route('admin.mail-center.library.index', 'templates');
        $favorite = route('admin.mail-center.library.templates.favorite');
        $catalog = app(ProfessionalTemplates::class)->entries();
        $this->assertCount(100, $catalog);
        foreach (['en', 'ar'] as $locale) {
            $subjects = array_column(array_column($catalog, $locale), 'subject');
            $bodies = array_column(array_column($catalog, $locale), 'body');
            $this->assertCount(100, array_unique($subjects));
            $this->assertCount(100, array_unique($bodies));
            $this->assertNotContains('', $bodies);
        }
        $this->assertEqualsCanonicalizing(MailLibraryItem::TEMPLATE_CATEGORIES, array_values(array_unique(array_column($catalog, 'category'))));
        $this->actingAs($owner)->get($library)->assertInertia(fn (Assert $page) => $page
            ->has('catalog', 100)->has('favorites', 0)->where('catalog.transcript-request.category', 'university'));
        $this->putJson($favorite, ['template' => 'missing', 'favorite' => true])->assertUnprocessable();
        for ($i = 0; $i < 2; $i++) {
            $this->put($favorite, ['template' => 'transcript-request', 'favorite' => true])->assertRedirect($library);
        }
        $this->get($library)->assertInertia(fn (Assert $page) => $page->where('favorites', ['transcript-request']));
        $this->actingAs($other)->get($library)->assertInertia(fn (Assert $page) => $page->has('favorites', 0));
        $this->actingAs($owner)->put($favorite, ['template' => 'transcript-request', 'favorite' => false])->assertRedirect($library);
        $this->assertDatabaseMissing('mail_library_items', ['user_id' => $owner->id, 'fingerprint' => 'transcript-request']);

        config(['mail-center.rich_templates' => false]);
        $this->get($library)->assertInertia(fn (Assert $page) => $page->where('catalog', null)->where('favoriteUrl', null));
        $this->put($favorite, ['template' => 'transcript-request', 'favorite' => true])->assertNotFound();
        config(['nexvary.edition' => 'website', 'mail-center.rich_templates' => true]);
        $this->get($library)->assertInertia(fn (Assert $page) => $page->where('catalog', null)->where('favoriteUrl', null));
        $this->put($favorite, ['template' => 'transcript-request', 'favorite' => true])->assertNotFound();
    }

    public function test_template_categories_use_distinct_editable_structures_and_allowlisted_email_styles(): void
    {
        config(['nexvary.edition' => 'mail-center']);
        $design = app(TemplateDesign::class);
        $formatter = app(FormattedBody::class);
        $structures = [];
        foreach (MailLibraryItem::TEMPLATE_CATEGORIES as $category) {
            $html = $design->catalog($category, 'رسالة اختبار', 'المقدمة. التفاصيل. المطلوب.');
            $structures[] = preg_replace('/>[^<]+</u', '><', $html);
            $stored = $formatter->sanitize($html);
            $this->assertStringContainsString('data-mail-design=', $stored);
            $this->assertStringContainsString('المطلوب.', $formatter->text($stored));
            $this->assertStringContainsString(' style="', $formatter->sanitize($stored, emailStyles: true));
        }
        $this->assertCount(13, array_unique($structures));
        $this->assertStringNotContainsString('style=', $formatter->sanitize('<p data-mail-design="invalid" style="color:red">Message</p>', emailStyles: true));

        config(['nexvary.edition' => 'website']);
        $this->assertSame('<p dir="auto">Message</p>', $formatter->sanitize('<p data-mail-design="callout">Message</p>', emailStyles: true));
    }

    public function test_autosave_checks_the_encrypted_template_revision_and_owner(): void
    {
        $this->withoutVite();
        config(['nexvary.edition' => 'mail-center', 'mail-center.rich_templates' => true]);
        $owner = $this->owner('autosave');
        $library = route('admin.mail-center.library.index', 'templates');
        $entry = [
            'title' => 'Draft template', 'mail_subject' => 'Subject',
            'mail_body' => '<p>Initial</p>', 'mail_body_format' => 'html',
            'locale' => 'en', 'category' => 'business',
        ];
        $record = MailLibraryItem::create(['user_id' => $owner->id, 'kind' => 'templates', 'entry' => $entry]);
        $url = route('admin.mail-center.library.update', ['templates', $record]);
        $revision = $this->actingAs($owner)->get($library)->inertiaProps('items.data.0.revision');
        $update = ['revision' => $revision, 'mail_body' => '<p>First</p><script>unsafe</script>'] + $entry;
        $next = $this->putJson($url, $update)->assertOk()->json('revision');
        $this->assertNotSame($revision, $next);
        $this->assertStringContainsString('First', $record->fresh()->entry['mail_body']);
        $this->assertStringNotContainsString('unsafe', $record->fresh()->entry['mail_body']);
        $this->putJson($url, ['mail_body' => '<p>Stale</p>'] + $update)->assertConflict();
        $this->putJson($url, ['revision' => $next, 'mail_subject' => ''] + $update)->assertUnprocessable();
        $this->putJson($url, ['revision' => $next, 'mail_body' => '<p>Latest</p>'] + $update)->assertOk();
        $this->assertStringContainsString('Latest', $record->fresh()->entry['mail_body']);
        $this->actingAs($this->owner('outside'))->putJson($url, $update)->assertNotFound();
        $this->actingAs($owner);
        config(['mail-center.rich_templates' => false]);
        $this->putJson($url, $update)->assertNotFound();
    }

    public function test_template_json_is_validated_and_imports_a_sanitized_owner_copy(): void
    {
        $this->withoutVite();
        config(['nexvary.edition' => 'mail-center', 'mail-center.rich_templates' => true]);
        $owner = $this->owner('one');
        $other = $this->owner('two');
        $import = route('admin.mail-center.library.templates.import');
        $library = route('admin.mail-center.library.index', 'templates');
        $entry = [
            'title' => 'Clean template',
            'mail_subject' => 'Imported subject',
            'mail_body' => '<p><strong>Safe copy</strong><img src="https://tracker.example/pixel"><script>unsafe script</script></p>',
            'mail_body_format' => MailDraft::RICH_TEXT,
            'locale' => 'en',
            'category' => 'business',
            'user_id' => $other->id,
        ];
        $file = static fn (array $data): UploadedFile => UploadedFile::fake()
            ->createWithContent('template.json', json_encode($data, JSON_THROW_ON_ERROR));
        $data = ['format' => 'nexvary-mail-template-v1', 'template' => $entry];

        $this->actingAs($owner)->postJson($import, ['template_file' => $file(['format' => 'wrong'])])
            ->assertUnprocessable()->assertJsonValidationErrors('template_file');
        $this->postJson($import, ['template_file' => $file(['template' => ['title' => 'partial']] + $data)])
            ->assertUnprocessable()->assertJsonValidationErrors('template_file');
        $this->postJson($import, ['template_file' => UploadedFile::fake()->create('oversized.json', 257)])
            ->assertUnprocessable()->assertJsonValidationErrors('template_file');
        $this->assertDatabaseCount('mail_library_items', 0);
        $this->post($import, ['template_file' => $file($data)])->assertRedirect($library);
        $saved = MailLibraryItem::query()->sole();
        $this->assertSame($owner->id, $saved->user_id);
        $this->assertArrayNotHasKey('user_id', $saved->entry);
        $this->assertStringContainsString('<strong>Safe copy</strong>', $saved->entry['mail_body']);
        $this->assertStringNotContainsString('unsafe script', $saved->entry['mail_body']);
        $this->assertStringNotContainsString('tracker.example', $saved->entry['mail_body']);

        $export = route('admin.mail-center.library.templates.export', $saved);
        $this->actingAs($other)->get($export)->assertNotFound();
        $package = $this->actingAs($owner)->get($export)->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="nexvary-template.json"')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private')
            ->assertJsonPath('template.mail_body', $saved->entry['mail_body'])->json();
        $this->post($import, ['template_file' => $file($package)])->assertRedirect($library);
        $this->assertDatabaseCount('mail_library_items', 2);
        $this->assertSame($saved->entry, MailLibraryItem::query()->latest('id')->firstOrFail()->entry);
        $this->assertDatabaseCount('mail_drafts', 0);
        config(['mail-center.rich_templates' => false]);
        $this->get($export)->assertNotFound();
        $this->post($import, ['template_file' => $file($data)])->assertNotFound();
    }

    public function test_template_preview_returns_sanitized_layout_and_plain_text_without_persisting(): void
    {
        config(['nexvary.edition' => 'mail-center', 'mail-center.rich_templates' => true]);
        $owner = $this->owner('preview');
        $preview = route('admin.mail-center.library.templates.preview');
        $source = [
            'mail_body_format' => 'html',
            'mail_body' => '<p><strong>Preview</strong> <a href="https://safe.example/test">Reference</a></p><img src="https://tracker.example/pixel"><script>unsafe</script>',
        ];

        $this->postJson($preview, $source)->assertUnauthorized();
        $html = $this->actingAs($owner)->postJson($preview, $source)->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private')
            ->assertJsonPath('body', 'Preview Reference (https://safe.example/test)')
            ->json('html');
        $this->assertStringContainsString('<strong>Preview</strong>', $html);
        $this->assertStringContainsString('Reference', $html);
        $this->assertStringNotContainsString('href', $html);
        $this->assertStringNotContainsString('tracker.example', $html);
        $this->assertStringNotContainsString('unsafe', $html);
        $this->assertDatabaseCount('mail_library_items', 0);
        $this->assertDatabaseCount('mail_drafts', 0);
        config(['mail-center.rich_templates' => false]);
        $this->postJson($preview, $source)->assertNotFound();
    }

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
            ->where('templates.0.body', $data['mail_body'])
            ->where('templates.0.format', 'text'));
        $this->actingAs($other)->get($drafts)->assertInertia(fn (Assert $page) => $page->has('templates', 0));
        $item = MailLibraryItem::query()->sole();
        $delete = route('admin.mail-center.library.destroy', ['templates', $item]);
        $this->deleteJson($delete)->assertNotFound();
        $this->actingAs($owner)->delete($delete)->assertRedirect();
        $this->assertModelMissing($item);
    }

    public function test_formatted_templates_prefill_only_for_the_owner_without_creating_a_draft(): void
    {
        $this->withoutVite();
        $owner = $this->owner('one');
        $other = $this->owner('two');
        $kind = 'templates';
        $url = route('admin.mail-center.library.store', $kind);
        $data = [
            'title' => 'تنسيق الرسالة',
            'mail_subject' => 'قالب بحث',
            'mail_body' => '**Private formatted template**',
            'category' => 'research',
            'locale' => 'ar',
        ];
        $this->actingAs($owner)->postJson($url, $data + ['mail_body_format' => 'html'])
            ->assertUnprocessable()->assertJsonValidationErrors('mail_body_format');
        $this->post($url, $data + ['mail_body_format' => 'markdown'])->assertSessionHasNoErrors();
        $template = MailLibraryItem::query()->sole();
        $compose = route('admin.mail-center.index', ['template' => $template->id], false);
        $this->assertStringNotContainsString('Private formatted template', DB::table('mail_library_items')->value('entry'));
        $this->get(route('admin.mail-center.library.index', $kind))->assertInertia(fn (Assert $page) => $page
            ->where('items.data.0.composeUrl', $compose)
            ->where('items.data.0.entry.mail_body_format', 'markdown')
            ->where('samples.en.research.subject', 'Research inquiry')
            ->where('samples.ar.research.subject', 'استفسار بحثي')
            ->has('samples.en', 13)
            ->has('samples.ar', 13));
        $this->put(route('admin.mail-center.library.update', [$kind, $template]), $data)->assertSessionHasNoErrors();
        $this->get($compose)->assertInertia(fn (Assert $page) => $page
            ->where('draft', null)
            ->where('selectedTemplate.subject', $data['mail_subject'])
            ->where('selectedTemplate.body', $data['mail_body'])
            ->where('selectedTemplate.format', 'markdown'));
        $this->assertDatabaseCount('mail_drafts', 0);
        $this->actingAs($other)->get($compose)->assertNotFound();
    }

    public function test_standalone_rich_templates_are_sanitized_before_storage_and_composition(): void
    {
        $this->withoutVite();
        config(['nexvary.edition' => 'mail-center', 'mail-center.rich_templates' => true]);
        $owner = $this->owner('rich');
        $url = route('admin.mail-center.library.store', 'templates');
        $data = [
            'title' => 'Research summary',
            'mail_subject' => 'ملخص البحث',
            'mail_body' => '<p dir="rtl" onclick="bad()"><strong>ملخص البحث</strong><img src="https://example.test/image.gif"></p>',
            'mail_body_format' => 'html',
            'category' => 'research',
            'locale' => 'ar',
        ];
        $this->actingAs($owner)->post($url, $data)->assertSessionHasNoErrors();
        $template = MailLibraryItem::forOwner($owner->id, 'templates')->sole();
        $body = '<p dir="auto"><strong>ملخص البحث</strong></p>';
        $this->assertSame($body, $template->entry['mail_body']);
        $this->get(route('admin.mail-center.index', ['template' => $template->id]))->assertInertia(fn (Assert $page) => $page
            ->where('selectedTemplate.body', $body)
            ->where('selectedTemplate.format', 'html'));
        $this->postJson($url, ['mail_body' => '<iframe src="https://example.test"></iframe>'] + $data)
            ->assertUnprocessable()->assertJsonValidationErrors('mail_body');

        config(['mail-center.rich_templates' => false]);
        $this->postJson($url, $data)->assertUnprocessable()->assertJsonValidationErrors('mail_body_format');
        $this->get(route('admin.mail-center.library.index', 'templates'))->assertInertia(fn (Assert $page) => $page
            ->where('richTemplates', false)
            ->where('items.data.0.entry.mail_body', $body));
    }

    public function test_copy_sources_are_owner_scoped_and_only_include_template_fields(): void
    {
        $this->withoutVite();
        config(['nexvary.edition' => 'mail-center']);
        $owner = $this->owner('copy-owner');
        $other = $this->owner('copy-other');
        $draft = MailDraft::query()->forceCreate([
            'user_id' => $owner->id,
            'subject' => 'A reusable message',
            'body' => 'Reusable draft text',
            'recipients' => ['recipient@example.test'],
        ]);
        $index = route('admin.mail-center.library.index', ['kind' => 'templates', 'draft' => $draft->id]);
        $this->actingAs($owner)->get($index)->assertInertia(fn (Assert $page) => $page
            ->where('copy.entry.mail_subject', $draft->subject)
            ->where('copy.entry.mail_body', $draft->body)
            ->missing('copy.entry.recipients'));
        $this->assertDatabaseCount('mail_library_items', 0);
        $this->actingAs($other)->get($index)->assertNotFound();

        $template = MailLibraryItem::query()->create([
            'user_id' => $owner->id, 'kind' => 'templates',
            'entry' => ['title' => 'Owner template', 'mail_subject' => $draft->subject, 'mail_body' => $draft->body],
        ]);
        $copy = route('admin.mail-center.library.index', ['kind' => 'templates', 'copy' => $template->id]);
        $this->get($copy)->assertNotFound();
        $this->actingAs($owner)->get($copy)->assertInertia(fn (Assert $page) => $page
            ->where('copy.entry.title', 'Owner template'));
        $this->assertDatabaseCount('mail_library_items', 1);
    }

    public function test_every_template_category_has_an_editable_bilingual_starter(): void
    {
        $categories = MailLibraryItem::TEMPLATE_CATEGORIES;
        foreach (['en', 'ar'] as $locale) {
            $samples = __('mail_templates', locale: $locale);
            $this->assertSame($categories, array_keys($samples));
            foreach ($samples as $sample) {
                $this->assertNotEmpty($sample['subject']);
                $this->assertStringContainsString("\n\n", $sample['body']);
                $this->assertStringNotContainsStringIgnoringCase('nexvary', $sample['body']);
            }
        }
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
