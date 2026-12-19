<?php

namespace Tests\Personal;

use App\Models\User;
use App\Support\PersonalArchive;
use App\Support\PersonalCatalog;
use App\Support\PersonalRelease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(config('nexvary.personal'));
        $this->artisan('personal:init')->assertSuccessful();
    }

    public function test_production_origin_is_checked_before_sessions(): void
    {
        $this->app['env'] = 'production';
        config(['app.url' => 'https://me.nexvary.com']);
        foreach (['http://me.nexvary.com', 'https://nexvary.com', 'https://me.nexvary.com:8443'] as $origin) {
            $response = $this->get($origin.'/');
            $response->assertStatus(421);
            $this->assertEmpty($response->headers->getCookies());
        }
        $this->get('https://me.nexvary.com/')->assertOk();
    }

    private function owner(): User
    {
        return User::create(['email' => uniqid().'@example.test', 'name' => 'Test', 'password' => bin2hex(random_bytes(20)), 'is_admin' => true, 'role' => 'owner', 'email_verified_at' => now()]);
    }

    public function test_private_by_default_and_no_corporate_routes(): void
    {
        $this->get('/')->assertOk()->assertSee('Ahmed Mahmoud')->assertDontSee('Black Eagle');
        $this->get('/?lang=ar')->assertOk()->assertSee('أحمد محمود');
        $this->get('/projects/nexvary-cx-cloud')->assertNotFound();
        $this->get('/secure-control')->assertRedirect();
        $this->get('/portfolio/bahrain')->assertRedirect();
        $this->get('/our-work')->assertNotFound();
        $this->post('/api/deployments/publish')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('bahrain')->assertDontSee('nexvary-cx-cloud');
        $this->actingAs(User::create(['email' => uniqid().'@example.test', 'name' => 'Test', 'password' => bin2hex(random_bytes(20)), 'is_admin' => true, 'email_verified_at' => now(), 'role' => 'editor']))->get('/secure-control')->assertForbidden();
        $this->actingAs($this->owner())->get('/portfolio/bahrain')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/secure-control?edit=me.site.home')->assertOk();
    }

    public function test_publication_filters_export_and_preview(): void
    {
        $this->actingAs($this->owner());
        $data = ['kind' => 'research', 'slug' => 'test', 'status' => 'published', 'position' => 2,
            'en' => ['title' => 'Example Study', 'date' => '2025-01-01', 'category' => 'ai', 'body' => '<script>alert(1)</script>', 'doi' => '10.0000/example'],
            'ar' => ['title' => 'دراسة اختبارية', 'category' => 'ai']];
        $this->post('/secure-control/save', $data + ['preview' => 'en'])->assertOk()->assertSee('Example Study');
        $this->get('/publications/test')->assertNotFound();
        $this->post('/secure-control/save', $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/publications/test')->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('Peer Reviewed');
        $this->get('/publications/test/bib')->assertSee('@misc{test');
        $this->get('/publications/test/ris')->assertSee('TI  - Example Study');
        $this->get('/publications?year=2025&category=ai')->assertSee('Example Study');
        $this->get('/search?q=دراسة')->assertSee('Example Study');
        $this->get('/research/ai?lang=ar')->assertSee('دراسة اختبارية');
    }

    public function test_project_lifecycle_and_rollback(): void
    {
        $this->actingAs($this->owner());
        $data = ['kind' => 'projects', 'slug' => 'sample', 'position' => 2, 'status' => 'published', 'en' => ['title' => 'Initial project']];
        $this->post('/secure-control/save', $data)->assertSessionHasNoErrors();
        $this->get('/projects/sample')->assertSee('Initial project');
        $data['original'] = 'me.projects.sample';
        $data['en']['title'] = 'Edited';
        $this->post('/secure-control/save', $data)->assertSessionHasNoErrors();
        $this->get('/projects/sample')->assertSee('Edited');
        $revision = DB::table('personal_revisions')->where('title', 'me.projects.sample')->value('id');
        $data['status'] = 'deleted';
        $this->post('/secure-control/save', $data)->assertSessionHasNoErrors();
        $this->get('/projects/sample')->assertNotFound();
        $this->post('/secure-control/restore/'.$revision)->assertRedirect();
        $this->get('/projects/sample')->assertNotFound();
        $this->assertDatabaseHas('content_blocks', ['key' => 'me.projects.sample', 'title' => 'Initial project', 'is_published' => false]);
    }

    public function test_contact_and_spam(): void
    {
        $data = ['name' => 'Example', 'subject' => 'Test subject', 'email' => 'test@example.org', 'message' => 'A test message', 'reason' => 'General Inquiry'];
        $this->post('/contact', $data + ['website' => 'spam'])->assertSessionHasErrors('website');
        $this->post('/contact', $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('contact_requests', 1);
    }

    public function test_media_access_and_achievement(): void
    {
        Storage::fake('local');
        $this->actingAs($this->owner());
        $file = UploadedFile::fake()->createWithContent('proof.pdf', "%PDF-1.4\n%%EOF");
        $hash = hash_file('sha256', $file->getRealPath());
        $this->post('/secure-control/upload', ['assets' => [$file, UploadedFile::fake()->image('test.jpg')]])->assertSessionHasNoErrors();
        $this->get('/media/'.$hash)->assertOk();
        $this->post('/secure-control/upload', ['assets' => [UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 4;')]])->assertStatus(422);
        $this->post('/secure-control/save', ['kind' => 'achievements', 'position' => 1, 'status' => 'published', 'en' => ['title' => 'Example award']])->assertSessionHasNoErrors();
        $row = PersonalCatalog::localized(PersonalCatalog::records())->firstWhere('kind', 'achievements');
        auth()->logout();
        $this->get('/media/'.$hash)->assertNotFound();
        $this->get('/verify/'.$row['slug'])->assertOk()->assertSee('Self-Declared')->assertSee('data-qr', false);
    }

    public function test_import_is_review_only(): void
    {
        Http::fake(['api.crossref.org/*' => Http::response(['message' => ['title' => ['Example study']]])]);
        $this->actingAs($this->owner())->post('/secure-control/import', ['identifier' => '10.1234/test'])->assertRedirect()->assertSessionHasInput('en.title', 'Example study');
        $this->post('/secure-control/import', ['identifier' => 'https://example.org'])->assertStatus(422);
        $this->get('/publications')->assertDontSee('Example study');
        Http::assertSentCount(1);
    }

    public function test_encrypted_editorial_backup_restores_only_into_empty_tables(): void
    {
        Storage::fake('local');
        $name = PersonalArchive::snapshot();
        $this->assertStringNotContainsString('Ahmed Mahmoud', Storage::disk('local')->get($name));
        $this->assertSame(34, PersonalCatalog::records(false)->count());
        DB::table('content_blocks')->delete();
        PersonalArchive::restore($name);
        $this->assertSame(34, PersonalCatalog::records(false)->count());
        $this->get('/')->assertSee('Ahmed Mahmoud');
        $this->expectException(\RuntimeException::class);
        PersonalArchive::restore($name);
    }

    public function test_batch_and_private_media_cannot_be_referenced_on_public_records(): void
    {
        $this->actingAs($this->owner());
        $keys = ['me.areas.ai', 'me.areas.water'];
        $this->post('/secure-control/batch', compact('keys') + ['operation' => 'reorder'])->assertSessionHasNoErrors();
        $this->assertSame(1, PersonalCatalog::records()['me.areas.ai']['en']['position']);
        $this->post('/secure-control/batch', compact('keys') + ['operation' => 'archived'])->assertSessionHasNoErrors();
        $this->get('/research/ai')->assertNotFound();
        $this->post('/secure-control/save', ['kind' => 'projects', 'slug' => 'sample', 'status' => 'published', 'position' => 1, 'en' => ['title' => 'Sample', 'cover' => str_repeat('a', 64)]])->assertSessionHasErrors('cover');
        $this->get('/projects/sample')->assertNotFound();
    }

    public function test_orcid_choices_and_datacite_fallback_do_not_publish(): void
    {
        $work = ['work-summary' => [['title' => ['title' => ['value' => 'Selected work']], 'external-ids' => ['external-id' => [['external-id-type' => 'doi', 'external-id-value' => '10.5281/zenodo.123']]]]]];
        Http::fake([
            'pub.orcid.org/*' => Http::response(['group' => [$work, $work]]),
            'zenodo.org/*' => Http::response(null, 403),
            'api.datacite.org/*' => Http::response(['data' => ['attributes' => ['doi' => '10.5281/zenodo.123', 'titles' => [['title' => 'Selected work']], 'publisher' => 'Zenodo']]]),
        ]);
        $this->actingAs($this->owner())->post('/secure-control/import', ['identifier' => '0009-0004-6718-2360'])->assertSessionHas('choices');
        $this->get('/secure-control?kind=research')->assertSee('Selected work');
        $this->post('/secure-control/import', ['identifier' => '123'])->assertSessionHasInput('en.publisher', 'Zenodo');
        $this->get('/publications')->assertDontSee('Selected work');
        Http::assertSentCount(3);
    }

    public function test_reply_goes_only_to_the_loopback_test_sink(): void
    {
        if (! getenv('ME_TEST_SMTP')) {
            $this->markTestSkipped('Requires local SMTP sink.');
        }
        config(['mail.default' => 'smtp', 'mail.mailers.smtp' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 2527, 'timeout' => 3], 'mail.from.address' => 'sender@example.test']);
        $this->post('/contact', ['name' => 'Example', 'subject' => 'Testing', 'email' => 'test-recipient@example.test', 'message' => 'A test message', 'reason' => 'General Inquiry'])->assertSessionHasNoErrors();
        $id = DB::table('contact_requests')->value('id');
        $this->actingAs($this->owner())->post('/secure-control/reply/'.$id, ['reply' => 'local SMTP delivery test'])->assertRedirect();
        $this->assertDatabaseHas('contact_requests', ['status' => 'replied']);
    }

    public function test_contributors_only_submit_drafts_and_disabled_sessions_are_denied(): void
    {
        $owner = $this->owner();
        $secret = bin2hex(random_bytes(20));
        $owner->update(['password' => $secret]);
        $password = bin2hex(random_bytes(20));
        $this->actingAs($owner)->post('/secure-control/accounts', ['role' => 'contributor', 'name' => 'Tester', 'email' => 'contributor@example.test', 'password' => $password, 'password_confirmation' => $password, 'current_password' => $secret])->assertSessionHasNoErrors();
        $writer = User::where('role', 'contributor')->firstOrFail();
        $this->actingAs($writer)->get('/secure-control')->assertOk()->assertSee('Submit a draft')->assertDontSee('Encrypted editorial');
        $this->post('/secure-control/submit', ['kind' => 'projects', 'locale' => 'en', 'title' => 'Private submission', 'summary' => 'Test'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('content_blocks', ['title' => 'Private submission', 'is_published' => false]);
        $this->post('/secure-control/save')->assertForbidden();
        $this->get('/portfolio')->assertForbidden();
        $this->actingAs($owner)->post('/secure-control/accounts', ['role' => 'disabled', 'id' => $writer->id, 'current_password' => $secret])->assertSessionHasNoErrors();
        $this->actingAs($writer->fresh())->get('/secure-control')->assertForbidden();
    }

    public function test_fortify_enrollment_challenge_and_recovery(): void
    {
        $owner = $this->owner();
        $password = bin2hex(random_bytes(20));
        $owner->update(compact('password'));
        $this->actingAs($owner)->post('/secure-control/security', ['action' => 'enable', 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post('/secure-control/security', ['action' => 'enable', 'current_password' => $password])->assertSessionHas('setup');
        $this->get('/secure-control')->assertOk()->assertSee('Authenticator code');
        $code = (new Google2FA)->getCurrentOtp(decrypt($owner->fresh()->two_factor_secret));
        $this->post('/secure-control/security', ['action' => 'confirm', 'current_password' => $password, 'code' => $code])->assertSessionHas('show_codes');
        $owner->refresh();
        $this->assertTrue($owner->hasEnabledTwoFactorAuthentication());
        $original = $owner->recoveryCodes();
        $this->post('/secure-control/security', ['action' => 'rotate', 'current_password' => $password])->assertSessionHas('show_codes');
        $owner->refresh();
        $this->assertEmpty(array_intersect($original, $owner->recoveryCodes()));
        $recovery = $owner->recoveryCodes()[0];
        $this->post('/secure-access/logout');
        $this->post('/secure-access/login', ['email' => $owner->email, 'password' => $password])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->post('/secure-access/two-factor-challenge', ['recovery_code' => $recovery])->assertRedirect();
        $this->assertAuthenticatedAs($owner);
        $this->assertNotContains($recovery, $owner->fresh()->recoveryCodes());
    }

    public function test_media_crop_gallery_metadata_and_revocation(): void
    {
        Storage::fake('local');
        $this->actingAs($this->owner());
        $image = UploadedFile::fake()->image('sample.jpg', 200, 100);
        $hash = hash_file('sha256', $image->getRealPath());
        $this->post('/secure-control/upload', ['assets' => [$image], 'public' => 1])->assertSessionHasNoErrors();
        $this->get('/secure-control?kind=projects')->assertOk()->assertSee('sample.jpg');
        $this->post('/secure-control/media/'.$hash, ['action' => 'details', 'alt_ar' => 'صورة اختبار'])->assertSessionHasNoErrors();
        $this->post('/secure-control/media/'.$hash, ['action' => 'crop', 'width' => 96, 'height' => 64, 'x' => 25, 'y' => 60])->assertRedirect();
        $copy = DB::table('content_blocks')->where('key', 'like', 'asset.%')->where('is_published', false)->firstOrFail();
        $bytes = Storage::disk('local')->get('personal/'.substr($copy->key, 6));
        $this->assertSame([96, 64], array_slice(getimagesizefromstring($bytes), 0, 2));
        $this->post('/secure-control/media/'.substr($copy->key, 6), ['action' => 'delete'])->assertRedirect();
        $this->assertDatabaseMissing('content_blocks', ['key' => $copy->key]);
        $this->post('/secure-control/media/'.$hash, ['action' => 'private'])->assertRedirect();
        $this->assertDatabaseHas('content_blocks', ['key' => 'asset.'.$hash, 'is_published' => false]);
        $this->post('/secure-control/media/'.$hash, ['action' => 'public'])->assertRedirect();
        $this->post('/secure-control/save', ['kind' => 'projects', 'slug' => 'gallery', 'status' => 'published', 'position' => 2, 'ar' => ['title' => 'عرض', 'gallery' => $hash]])->assertSessionHasNoErrors();
        $this->get('/projects/gallery?lang=ar')->assertSee('صورة اختبار');
        $this->post('/secure-control/media/'.$hash, ['action' => 'delete'])->assertSessionHasErrors('asset');
    }

    public function test_custom_navigation_seo_locale_metrics_and_preview(): void
    {
        $this->get('/?lang=ar')->assertOk();
        $this->post('/contact', [])->assertSessionHasErrors(['name' => 'حقل الاسم مطلوب.']);
        $this->assertDatabaseHas('personal_views', ['section' => 'home', 'locale' => 'ar', 'views' => 1]);
        $this->actingAs($this->owner());
        $data = ['kind' => 'site', 'slug' => 'home', 'original' => 'me.site.home', 'position' => 1, 'status' => 'published', 'en' => ['title' => 'Edited Name', 'seo_title' => 'SEO example', 'menu' => 'projects,home', 'nav_projects' => 'Case studies', 'sections' => 'about', 'lighting' => 'Off']];
        $this->post('/secure-control/preview', $data)->assertSessionHasErrors('preview');
        $this->post('/secure-control/preview', $data + ['preview' => 'en', 'theme' => 'light'])->assertOk()->assertSee('Case studies')->assertSee('class="light"', false);
        $this->get('/?lang=en')->assertDontSee('Edited Name');
        $this->post('/secure-control/save', $data)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Case studies')->assertSee('SEO example')->assertDontSee('Nuclear Energy');
        $this->get('/secure-control')->assertSee('Translation coverage')->assertSee('Page views');
    }

    public function test_catalog_defaults_are_private_and_idempotent(): void
    {
        $this->artisan('personal:init')->assertSuccessful();
        $rows = PersonalCatalog::localized(PersonalCatalog::records(false));
        foreach (['profiles' => 12, 'portfolio' => 5, 'projects' => 10] as $kind => $count) {
            $this->assertCount($count, $rows->where('kind', $kind));
            $this->assertCount(0, PersonalCatalog::localized(PersonalCatalog::records())->where('kind', $kind));
        }
        $this->assertSame('0009-0004-6718-2360', $rows['me.profiles.orcid']['identifier']);
        $this->assertSame('ROA-2286-2026', $rows['me.profiles.researcherid']['identifier']);
        $this->get('/profiles')->assertDontSee('ROA-2286-2026')->assertDontSeeText('0009-0004-6718-2360')->assertDontSee('/profiles/orcid')->assertSee('https://orcid.org/0009-0004-6718-2360');
        $this->get('/')->assertSee('hreflang="ar"', false)->assertSee('ProfilePage')->assertSee('og:image')->assertSee('rel="canonical"', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow:');
        $this->actingAs($this->owner());
        foreach (array_keys(config('portfolio.types')) as $type) {
            $this->get('/secure-control?kind='.$type.'&lang=ar')->assertOk()->assertSee(config("portfolio.types.$type.1"));
        }
        $this->post('/secure-control/save', ['kind' => 'portfolio', 'position' => 1, 'status' => 'published', 'slug' => 'example', 'en' => ['title' => 'Selected studies', 'selection' => 'me.areas.ai,me.projects.nexvary-cx-cloud']])->assertSessionHasNoErrors();
        $this->get('/portfolio/example?lang=en')->assertSee('Selected studies')->assertSee('Artificial Intelligence')->assertDontSee('CX Cloud')->assertSee('data-qr');
        $this->get('/sitemap.xml')->assertDontSee('portfolio/example');
    }

    public function test_achievement_evidence_and_consistent_expiry(): void
    {
        Storage::fake('local');
        $this->actingAs($this->owner());
        $file = UploadedFile::fake()->createWithContent('proof.pdf', "%PDF-1.4\n%%EOF");
        $hash = hash_file('sha256', $file->getRealPath());
        $this->post('/secure-control/upload', ['assets' => [$file]])->assertSessionHasNoErrors();
        $this->post('/secure-control/media/'.$hash, ['action' => 'public'])->assertSessionHasNoErrors();
        $data = ['kind' => 'achievements', 'position' => 1, 'status' => 'published', 'en' => ['title' => 'Example credential', 'type' => 'Certificate', 'organization' => 'Example issuer', 'verification' => 'Documented', 'date' => '2020-01-01', 'reviewed' => '2023-01-02', 'expiry' => '2024-01-01', 'evidence' => $hash, 'url' => 'https://example.org/proof'], 'ar' => ['title' => 'مثال تجريبي']];
        $this->post('/secure-control/save', $data)->assertSessionHasNoErrors();
        $row = PersonalCatalog::localized(PersonalCatalog::records())->firstWhere('kind', 'achievements');
        $this->get('/verify/'.$row['slug'])->assertSee('Expired')->assertSee('Example issuer')->assertSee($hash)->assertSee('2023-01-02')->assertSee('https://example.org/proof');
        $this->get('/verify/'.$row['slug'].'?lang=ar')->assertSee('منتهي الصلاحية');
        $this->get('/achievements?lang=en&type=Certificate')->assertSee('Example credential');
        $this->get('/achievements?type=Membership')->assertDontSee('Example credential');
        $data['original'] = $row['key'];
        $data['slug'] = $row['slug'];
        $data['en']['verification'] = 'Revoked';
        $this->post('/secure-control/save', $data)->assertSessionHasNoErrors();
        $this->get('/verify/'.$row['slug'])->assertSee('Revoked');
        $data['ar']['verification'] = 'Documented';
        $this->post('/secure-control/save', $data)->assertSessionHasErrors('verification');
    }

    public function test_expanded_editorial_fields_and_relations(): void
    {
        $this->actingAs($this->owner());
        foreach ([
            ['timeline', 'sample', ['title' => 'Test milestone', 'date' => '2023-03-01']],
            ['about', 'bio', ['title' => 'Bio', 'experience' => 'Test experience', 'skills' => 'Test skills', 'interests' => 'Sample interests', 'entrepreneurship' => 'Test venture', 'vision' => 'Test vision']],
            ['areas', 'field', ['title' => 'New field']],
            ['categories', 'sample', ['title' => 'Sample category']],
            ['research', 'demo', ['title' => 'Sample paper', 'category' => 'field', 'authors' => 'Test author', 'abstract' => 'Test abstract', 'methodology' => 'Test methodology', 'findings' => 'Test findings', 'limitations' => 'Test limitations', 'references' => 'Test references', 'review' => 'Under Review', 'license' => 'Test license']],
            ['projects', 'study', ['title' => 'Test platform', 'stage' => 'Prototype', 'contribution' => 'Sample contribution', 'category' => 'sample', 'related' => 'research.demo', 'documentation' => 'https://example.org/manual']],
        ] as [$kind,$slug,$en]) {
            $this->post('/secure-control/save', compact('kind', 'slug', 'en') + ['status' => 'published', 'position' => 4, 'original' => $kind === 'about' ? 'me.about.bio' : null])->assertSessionHasNoErrors();
        }
        $this->get('/about')->assertSee('Test milestone')->assertSee('Test experience')->assertSee('Test skills')->assertSee('Test vision')->assertSee('Test venture')->assertSee('Sample interests');
        $this->get('/research/field')->assertSee('Sample paper');
        $this->get('/publications/demo')->assertSee('Test author')->assertSee('Test abstract')->assertSee('Test methodology')->assertSee('Test findings')->assertSee('Test limitations')->assertSee('Test references')->assertSee('Under Review')->assertSee('Test license')->assertSee('ScholarlyArticle');
        $this->get('/projects?category=sample')->assertSee('Test platform');
        $this->get('/projects/study')->assertSee('Sample paper')->assertSee('Prototype')->assertSee('Sample contribution')->assertSee('https://example.org/manual');
    }

    public function test_localized_documents_and_home_asset_selection(): void
    {
        Storage::fake('local');
        $this->actingAs($this->owner());
        $files = [UploadedFile::fake()->image('photo.jpg', 310, 320), UploadedFile::fake()->createWithContent('en.pdf', "%PDF-1.4\nEN\n%%EOF"), UploadedFile::fake()->createWithContent('ar.pdf', "%PDF-1.4\nAR\n%%EOF")];
        [$image,$en,$ar] = array_map(fn ($f) => hash_file('sha256', $f->getRealPath()), $files);
        $this->post('/secure-control/upload', ['assets' => $files, 'public' => 1, 'folder' => 'sample folder', 'alt_en' => 'Example cover'])->assertSessionHasNoErrors();
        $this->post('/secure-control/upload', ['assets' => [UploadedFile::fake()->createWithContent('second.pdf', "%PDF-1.4\nEN\n%%EOF")]])->assertSessionHasNoErrors();
        $this->assertSame(3, DB::table('content_blocks')->where('key', 'like', 'asset.%')->count());
        $this->get('/media/'.$image.'?thumb')->assertHeader('Content-Type', 'image/webp');
        $this->post('/secure-control/save', ['kind' => 'site', 'original' => 'me.site.home', 'slug' => 'home', 'position' => 1, 'status' => 'published', 'en' => ['title' => 'Sample home', 'reactor' => 'photo', 'portrait' => $image, 'logo' => $image, 'lab' => $image, 'cv' => $en, 'dossier' => $ar, 'lighting' => 'Subtle', 'accent' => '#ddb879', 'limit' => 3]])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('reactor.webp')->assertSee($image)->assertSee('Subtle')->assertSee('#ddb879');
        $this->get('/about')->assertSee($en)->assertSee($ar)->assertSee($image);
        $this->post('/secure-control/save', ['kind' => 'research', 'slug' => 'sample', 'position' => 1, 'status' => 'published', 'featured' => 1, 'en' => ['title' => 'Paper', 'pdf' => $en, 'extra' => $ar, 'version' => 'v3', 'citation' => 'Sample citation', 'doi' => '10.0000/test'], 'ar' => ['title' => 'اختبار', 'pdf' => $ar]])->assertSessionHasNoErrors();
        $this->get('/publications/sample')->assertSee($en)->assertSee($ar)->assertSee('Sample citation')->assertSee('v3')->assertSee('Copy link');
        $this->get('/publications/sample?lang=ar')->assertSee($ar)->assertSee('اختبار');
        $this->get('/secure-control?lang=en')->assertSee('sample folder')->assertSee('Example cover')->assertSee('research.sample')->assertSee('file-filter');
    }

    public function test_inbox_and_contact_rate_limit(): void
    {
        $data = ['name' => 'Guest', 'subject' => 'Example inquiry', 'email' => 'recipient@example.test', 'message' => 'Collaboration request', 'reason' => 'Technology Partnership'];
        for ($i = 0; $i < 5; $i++) {
            $this->post('/contact', $data)->assertSessionHasNoErrors()->assertRedirect();
        }
        $this->post('/contact', $data)->assertStatus(429);
        $this->actingAs($this->owner())->get('/secure-control')->assertSee('recipient@example.test')->assertSee('Collaboration request')->assertSee('Technology Partnership');
    }

    public function test_rc4_search_pages_and_bilingual_filters(): void
    {
        foreach (range(1, 50) as $batch) {
            $rows = [];
            foreach (range(1, 40) as $i) {
                $id = sprintf('%04d', ($batch - 1) * 40 + $i);
                $rows[] = ['key' => 'me.projects.load-'.$id, 'locale' => 'en', 'is_published' => true, 'title' => 'Sample '.$id, 'body' => json_encode(['position' => 1, 'summary' => 'library needle', 'date' => '2025-01-01', 'category' => 'demo', 'status' => 'published'])];
            }
            DB::table('content_blocks')->insert($rows);
        }
        $query = '/search?q=needle&language=en&year=2025&category=demo';
        $this->get($query)->assertSee('Sample 0001')->assertSee('Sample 0020')->assertDontSee('Sample 0021')->assertSee('rel="next"', false);
        $this->get($query.'&page=100')->assertSee('Sample 2000')->assertDontSee('Sample 1980')->assertDontSee('rel="next"', false);
        $this->get('/search?q=%25')->assertDontSee('Sample 0001');
        $this->get('/search?q=needle&language=ar')->assertDontSee('Sample 0001');
        $this->assertCount(20, PersonalCatalog::search(['q' => 'needle'], false));
    }

    public function test_rc4_credentials_and_categories(): void
    {
        $this->actingAs($this->owner());
        $this->post('/secure-control/save', ['kind' => 'credentials', 'status' => 'published', 'position' => 1, 'slug' => 'example', 'en' => ['title' => 'Example credential group']])->assertSessionHasNoErrors();
        foreach (['Certificate', 'Membership', 'Conference', 'Award'] as $type) {
            $this->post('/secure-control/save', ['kind' => 'achievements', 'status' => 'published', 'position' => 1, 'en' => ['title' => 'Example '.$type, 'type' => $type, 'organization' => 'Test issuer', 'venue' => 'Test venue', 'role' => 'Test role', 'credential' => 'example', 'certificate' => 'Number 123', 'date' => '2024-01-01']])->assertSessionHasNoErrors();
            $this->get('/achievements?type='.$type)->assertSee('Example '.$type);
        }
        $this->get('/achievements?credential=example')->assertSee('Example Certificate')->assertSee('Example Membership')->assertSee('Example Conference')->assertSee('Example Award');
        $this->get('/achievements?credential=unknown')->assertDontSee('Example Membership');
        $row = PersonalCatalog::localized(PersonalCatalog::records())->firstWhere('type', 'Conference');
        $this->get('/verify/'.$row['slug'])->assertSee('Test venue')->assertSee('Example credential group')->assertSee('Test role')->assertSee('Number 123');
    }

    public function test_rc4_programs_and_private_documents(): void
    {
        $this->actingAs($this->owner());
        foreach (config('portfolio.options.program') as $program) {
            $slug = 'sample-'.strtolower($program);
            $this->post('/secure-control/save', ['kind' => 'portfolio', 'status' => 'draft', 'position' => 1, 'slug' => $slug, 'en' => ['title' => 'Example dossier', 'program' => $program, 'selection' => 'me.areas.ai,me.projects.nexvary-cx-cloud'], 'ar' => ['title' => 'تجربة', 'program' => $program, 'selection' => 'me.areas.ai']])->assertSessionHasNoErrors();
            foreach (['ar', 'en'] as $lang) {
                $this->get("/portfolio/$slug?lang=$lang")->assertOk()->assertSee('data-program="'.$program.'"', false)->assertSee('/research/ai?lang='.$lang)->assertDontSee('CX Cloud')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
            }
        }
        auth()->logout();
        $this->get('/portfolio/sample-research')->assertRedirect();
        $this->get('/search?q=dossier')->assertDontSee('Example dossier');
    }

    public function test_rc4_release_refuses_modified_unsigned_and_downgraded_bundles(): void
    {
        $disk = Storage::fake('local');
        $root = $disk->path('');
        $key = sodium_crypto_sign_keypair();
        $version = '1.0.0-rc.7';
        $name = 'me-releases/NEXVARY-ME-'.$version;
        $disk->put($name.'.files.json', '{}');
        $raw = json_encode(['source' => str_repeat('a', 40), 'signer_sha256' => hash('sha256', sodium_crypto_sign_publickey($key)), 'files_sha256' => hash('sha256', '{}'), 'product' => 'NEXVARY-ME', 'version' => $version, 'from' => [PersonalRelease::VERSION], 'php' => '8.3', 'sha256' => hash('sha256', 'example')]);
        $disk->put($name.'.json', $raw);
        $disk->put($name.'.zip', 'example');
        $this->assertNull(PersonalRelease::catalog($root)[$version]);
        $disk->put('me-trust.pub', bin2hex(sodium_crypto_sign_publickey($key)));
        $disk->put($name.'.sig', bin2hex(sodium_crypto_sign_detached($raw, sodium_crypto_sign_secretkey($key))));
        $this->assertSame($version, PersonalRelease::catalog($root)[$version]['version']);
        $disk->put($name.'.files.json', 'changed');
        $this->assertNull(PersonalRelease::catalog($root, $errors)[$version]);
        $this->assertSame('inventory', $errors[$version]);
        $this->assertStringContainsString('فهرس', PersonalRelease::reason($errors[$version], true));
        $disk->put($name.'.files.json', '{}');
        $disk->put('me-trust.pub', str_repeat('0', 64));
        $this->assertNull(PersonalRelease::catalog($root)[$version]);
        $disk->put('me-trust.pub', bin2hex(sodium_crypto_sign_publickey($key)));
        try {
            PersonalRelease::verify($root, $version, '1.0.0-rc.2');
            $this->fail('Unexpected upgrade path');
        } catch (\RuntimeException $e) {
            $this->assertSame('compatibility', $e->getMessage());
        }
        $disk->put($name.'.zip', 'changed');
        $this->assertNull(PersonalRelease::catalog($root)[$version]);
        $disk->put($name.'.zip', 'example');
        $disk->put($name.'.json', $raw.' ');
        $this->assertNull(PersonalRelease::catalog($root)[$version]);
        $this->expectException(\RuntimeException::class);
        PersonalRelease::verify($root, $version, $version);
    }

    public function test_rc4_password_change_recovery_audit_and_owner_gate(): void
    {
        $owner = $this->owner();
        $password = bin2hex(random_bytes(18));
        $owner->update(compact('password'));
        $replacement = bin2hex(random_bytes(18));
        $this->actingAs($owner)->get('/secure-control')->assertSee('Installed version')->assertSee('1.0.0-rc.6.41')->assertHeader('X-Frame-Options', 'DENY');
        $this->post('/secure-control/security', ['current_password' => 'wrong', 'action' => 'check-release'])->assertSessionHasErrors('current_password');
        $this->post('/secure-control/security', ['current_password' => $password, 'action' => 'stage-release', 'digest' => 'bad'])->assertSessionHasErrors('digest');
        $this->put('/secure-control/users/password', ['current_password' => $password, 'password' => $replacement, 'password_confirmation' => $replacement])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertTrue(Hash::check($replacement, $owner->fresh()->password));
        $this->actingAs($owner->fresh());
        $this->post('/secure-control/security', ['current_password' => $replacement, 'action' => 'update', 'version' => '9.0.0'])->assertSessionHasErrors('version');
        $audit = DB::table('security_audit_events')->get();
        $this->assertNotEmpty($audit);
        $this->assertStringNotContainsString($replacement, $audit->toJson());
        $this->assertStringNotContainsString($password, $audit->toJson());
        $next = bin2hex(random_bytes(18));
        $this->artisan('personal:recover', ['email' => $owner->email])->expectsQuestion('New password (16+ characters)', $next)->assertSuccessful();
        $this->assertTrue(Hash::check($next, $owner->fresh()->password));
    }

    public function test_rc4_hero_order_project_assets_and_hidden_content(): void
    {
        Storage::fake('local');
        $this->actingAs($this->owner());
        $this->post('/secure-control/save', ['kind' => 'site', 'slug' => 'home', 'original' => 'me.site.home', 'position' => 1, 'status' => 'published', 'en' => ['title' => 'Hero Subject', 'summary' => 'Intro text', 'hero_order' => 'summary,title', 'specialties' => 'Hidden subject', 'lab_visibility' => 'Hidden', 'reactor_visibility' => 'Hidden']])->assertSessionHasNoErrors();
        $this->get('/')->assertSeeInOrder(['<div class="intro">', 'Intro text', '<h1>Hero'], false)->assertDontSee('Hidden subject')->assertDontSee('fetchpriority="high"', false);
        $pdf = UploadedFile::fake()->createWithContent('file.pdf', "%PDF-1.4\n%%EOF");
        $hash = hash_file('sha256', $pdf->getRealPath());
        $this->post('/secure-control/upload', ['assets' => [$pdf], 'public' => 1])->assertSessionHasNoErrors();
        $project = ['kind' => 'projects', 'slug' => 'demo', 'position' => 1, 'status' => 'published', 'en' => ['title' => 'Demo', 'role_proof' => $hash, 'file_kind' => 'Report', 'attachment' => $hash, 'contribution' => 'Fixture contribution']];
        $this->post('/secure-control/save', $project)->assertSessionHasNoErrors();
        $this->get('/projects/demo')->assertSee('Report')->assertSee($hash)->assertSee('Fixture contribution');
        $project['original'] = 'me.projects.demo';
        $project['en']['clip'] = $hash;
        $this->post('/secure-control/save', $project)->assertSessionHasErrors('clip');
        foreach (config('portfolio.types') as $kind => $labels) {
            foreach (PersonalCatalog::fields($kind) as $field) {
                $this->assertNotEmpty(config('personal-fields.'.$field), $field);
            }
        }
    }

    public function test_rc6_private_errors_and_locale_retention(): void
    {
        foreach (['ar', 'en'] as $i => $lang) {
            $this->get('/media/'.str_repeat('a', 64).'?lang='.$lang)->assertNotFound()->assertSee(config('personal-errors.404')[1 - $i])->assertHeader('X-Robots-Tag', 'noindex, nofollow');
            $this->get('/projects/nonexistent')->assertNotFound()->assertSee(config('personal-errors.404')[1 - $i]);
        }
        $this->get('/portfolio/test')->assertRedirect();
        $this->get('/search?q=secret')->assertDontSee('me.portfolio.');
        foreach (config('personal-errors') as $messages) {
            $this->assertCount(2, $messages);
            $this->assertMatchesRegularExpression('/[a-z]/i', $messages[0]);
            $this->assertMatchesRegularExpression('/[\x{0600}-\x{06ff}]/u', $messages[1]);
        }
    }

    public function test_rc6_showcase_is_additive_localized_and_limited(): void
    {
        $this->artisan('personal:showcase')->assertSuccessful();
        $this->get('/?lang=ar')->assertSee('من البحث إلى الابتكار')->assertSee('NEXVARY RankForge')->assertSee('الصيانة التنبؤية');
        $this->get('/publications/zenodo-24525493?lang=en')->assertSee('L-READY')->assertSee('https://zenodo.org/doi/10.5281/zenodo.24525493')->assertDontSee('Peer Reviewed');
        PersonalCatalog::write('me.projects.rankforge', ['en' => ['title' => 'Owner edit']], 'draft', 2, true);
        $this->artisan('personal:showcase')->assertSuccessful();
        $this->get('/')->assertDontSee('Owner edit')->assertDontSee('NEXVARY RankForge');
        foreach (range(1, 7) as $i) {
            PersonalCatalog::write('research.study-'.$i, ['en' => ['title' => 'Study '.$i]], 'published', 10 + $i, true);
        }
        $this->assertSame(6, substr_count($this->get('/')->getContent(), 'class="tile paper"'));
    }

    public function test_rc6_github_is_owner_only_and_never_publishes_or_copies_private_metadata(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.github.com/users/nexvary/repos*' => Http::response([['name' => 'Visible', 'owner' => ['login' => 'nexvary']], ['name' => 'Other', 'owner' => ['login' => 'another']]]),
            'api.github.com/repos/nexvary/Visible' => Http::response(['name' => 'Visible', 'full_name' => 'nexvary/Visible', 'private' => false, 'visibility' => 'public', 'description' => 'Draft summary']),
            'api.github.com/repos/nexvary/Hidden' => Http::response(['full_name' => 'nexvary/Hidden', 'private' => true, 'description' => 'Confidential']),
        ]);
        $path = '/secure-control/repository';
        $this->post($path)->assertRedirect();
        Http::assertNothingSent();
        $this->actingAs($this->owner())->post($path)->assertSessionHas('repositories', ['Visible']);
        $this->get('/secure-control?kind=projects')->assertSee('Visible')->assertDontSee('>Other<', false);
        $this->post($path, ['repository' => '../other'])->assertSessionHasErrors('repository');
        foreach (['Hidden', 'Visible'] as $repo) {
            $this->post($path, ['repository' => $repo, 'status' => 'published'])->assertRedirect()->assertSessionHasNoErrors();
        }
        $drafts = DB::table('content_blocks')->where('key', 'like', 'me.projects.review-%')->get();
        $this->assertCount(2, $drafts);
        $this->assertSame(0, $drafts->sum('is_published'));
        $this->assertStringContainsString('Draft summary', $drafts->toJson());
        $this->assertStringNotContainsString('Confidential', $drafts->toJson());
        $this->assertStringNotContainsString('Hidden', $drafts->toJson());
        $this->get('/projects')->assertDontSee('Draft summary');
    }

    public function test_rc61_review_project_translations_and_gallery_before_publication(): void
    {
        Storage::fake('local');
        Http::fake(['api.github.com/repos/nexvary/Example' => Http::response([
            'name' => 'Example', 'full_name' => 'nexvary/Example', 'private' => false, 'visibility' => 'public', 'description' => 'Unreviewed',
        ])]);
        $this->actingAs($this->owner())->post('/secure-control/repository', ['repository' => 'Example'])->assertRedirect();
        $row = DB::table('content_blocks')->where('title', 'Example')->firstOrFail();
        $slug = substr($row->key, strlen('me.projects.'));
        $this->get('/secure-control?edit='.$row->key)->assertSee('Unreviewed');
        $image = UploadedFile::fake()->image('view.png', 320, 200);
        $hash = hash_file('sha256', $image->getRealPath());
        $this->post('/secure-control/upload', ['assets' => [$image], 'public' => 1])->assertSessionHasNoErrors();
        $data = ['kind' => 'projects', 'original' => $row->key, 'slug' => $slug, 'status' => 'draft', 'position' => 1];
        foreach (['en' => 'Reviewed example', 'ar' => 'مثال للمراجعة'] as $language => $title) {
            $data[$language] = compact('title') + ['summary' => $title.' 123', 'stage' => 'Development', 'version' => '0.1', 'gallery' => $hash, 'screen' => 'cx'];
        }
        $this->post('/secure-control/save', $data)->assertSessionHasNoErrors();
        $this->get('/projects/'.$slug)->assertNotFound();
        $this->post('/secure-control/repository', ['repository' => 'Example'])->assertRedirect(route('admin.dashboard', ['edit' => $row->key]));
        $this->get('/secure-control?edit='.$row->key)->assertSee('مثال للمراجعة')->assertSee('Reviewed example');
        $data['status'] = 'published';
        $this->post('/secure-control/save', $data)->assertSessionHasNoErrors();
        foreach (['ar', 'en'] as $language) {
            $this->get('/projects/'.$slug.'?lang='.$language)->assertOk()->assertSee($data[$language]['summary'])->assertSee('0.1')->assertSee($hash)->assertSee('data-zoom', false);
        }
    }

    public function test_rc61_reports_and_version_gate(): void
    {
        $this->artisan('personal:showcase')->assertSuccessful();
        foreach (['ar', 'en'] as $language) {
            $this->get('/?lang='.$language)->assertSee('brands.svg#github')->assertSee('brands.svg#orcid')->assertSee('brands.svg#zenodo')->assertSee('mailto:founder@nexvary.com');
            foreach (['24525493', '24524599', '24523856'] as $id) {
                $this->get('/publications/zenodo-'.$id.'?lang='.$language)->assertOk()
                    ->assertSee('id="abstract"', false)->assertSee('id="methodology"', false)->assertSee('id="findings"', false)
                    ->assertSee('https://doi.org/10.5281/zenodo.'.$id)->assertSee('https://zenodo.org/doi/10.5281/zenodo.'.$id);
            }
        }
        foreach (['1.0.0-rc.6.3' => 'signature', '1.0.0-rc.6.3.1' => 'version', '1.0.0-rc.6.2' => 'version'] as $version => $reason) {
            try {
                PersonalRelease::verify(Storage::fake('local')->path(''), $version, '1.0.0-rc.6.2');
                $this->fail('Unverified upgrade');
            } catch (\RuntimeException $e) {
                $this->assertSame($reason, $e->getMessage());
            }
        }
    }

    public function test_tree_and_collection_preserve_visibility_and_navigation(): void
    {
        $this->artisan('personal:showcase')->assertSuccessful();
        $this->get('/achievements?lang=ar')->assertOk()->assertSee('تأسيس الشركة')->assertSee('NEXVARY FoodGuard')->assertSee('tughra.webp');
        $this->get('/projects?category=web')->assertSee('NEXVARY MQ')->assertDontSee('NEXVARY FoodGuard');
        $this->get('/publications/zenodo-25317551?lang=en')->assertOk()->assertSee('10.5281/zenodo.25317551');
        foreach (['24429525', '24450016', '24439490', '24440953', '24444168'] as $doi) {
            foreach (['ar', 'en'] as $lang) {
                $this->get('/publications/zenodo-'.$doi.'?lang='.$lang)->assertOk()->assertSee('https://zenodo.org/doi/10.5281/zenodo.'.$doi);
            }
        }
        $this->get('/projects/food?lang=ar')->assertSee('مرشح للإصدار');
        $this->get('/projects/tower?lang=en')->assertSee('Released');
        $this->assertSame(17, PersonalCatalog::localized(PersonalCatalog::records())->where('kind', 'research')->count());
        $this->actingAs($this->owner())->get('/secure-control?kind=nodes')->assertOk()->assertSee('en[parent]');
        $node = ['kind' => 'nodes', 'slug' => 'demo', 'position' => 8, 'status' => 'published', 'en' => ['title' => 'Branch example', 'parent' => 'company']];
        $this->post('/secure-control/save', $node)->assertSessionHasNoErrors();
        $this->get('/achievements?lang=en')->assertSee('Branch example');
        $node['original'] = 'me.nodes.demo';
        $node['en']['parent'] = 'demo';
        $this->post('/secure-control/save', $node)->assertSessionHasErrors('parent');
        $node['en']['parent'] = 'company';
        $node['status'] = 'draft';
        $this->post('/secure-control/save', $node)->assertSessionHasNoErrors();
        $this->get('/achievements')->assertDontSee('Branch example');
    }

    public function test_news_scheduling_and_visibility(): void
    {
        $this->artisan('personal:showcase')->assertSuccessful();
        $this->get('/news?topic=energy&lang=en')->assertOk()->assertSee('Paks')->assertDontSee('Atlanta');
        $this->get('/news/paks-review?lang=ar')->assertSee('باكش')->assertSee('iaea.org')->assertSee('أخبار ذات صلة');
        $this->actingAs($this->owner());
        $story = ['kind' => 'news', 'slug' => 'scheduled', 'status' => 'published', 'position' => 1];
        $story['en'] = ['title' => 'ScheduledFixture', 'publish_at' => now('UTC')->addHour()->format('Y-m-d\TH:i'),
            'source' => 'iaea', 'topic' => 'energy', 'date' => '2026-12-17', 'body' => 'Text', 'summary' => 'Lead', 'keywords' => 'energy', 'illustration' => 'lab'];
        $this->post('/secure-control/save', $story)->assertSessionHasErrors('url');
        $story['en']['url'] = 'https://www.iaea.org/topics/fusion';
        $story['ar'] = ['title' => 'اختبار الجدولة'] + $story['en'];
        unset($story['ar']['publish_at']);
        $this->post('/secure-control/save', $story)->assertSessionHasNoErrors();
        $this->get('/news/scheduled?lang=ar')->assertNotFound();
        $this->get('/search?q=ScheduledFixture')->assertDontSeeText('ScheduledFixture');
        $this->get('/news')->assertDontSee('/news/scheduled');
        $this->travel(65)->minutes();
        $this->get('/news/scheduled?lang=ar')->assertOk()->assertSee('اختبار الجدولة');
        $this->get('/search?q=ScheduledFixture&lang=en')->assertSee('/news/scheduled');
    }

    public function test_studio_identity_library_and_contact_controls(): void
    {
        $this->artisan('personal:showcase')->assertSuccessful();
        $this->get('/memberships?lang=en')->assertSee('Research identity')->assertSee('CERN Indico')->assertSee('non-IEEE member')->assertSee('ROA-2286-2026')->assertDontSee('American Physical Society');
        $this->get('/memberships?lang=ar')->assertSee('مستخدم خارجي مسجّل')->assertSee('زينودو');
        $this->get('/?lang=en')->assertSee('class="executive-header"', false)->assertSee('class="nav-dropdown"', false);
        $rows = PersonalCatalog::localized(PersonalCatalog::records());
        $this->assertCount(6, $rows->where('kind', 'memberships'));
        $this->artisan('personal:showcase')->assertSuccessful();
        $this->assertCount(6, PersonalCatalog::localized(PersonalCatalog::records())->where('kind', 'memberships'));
        $this->get('/achievements?lang=en')->assertSee('/memberships/orcid')->assertDontSee('class="result glass"', false)->assertDontSee('?credential=');
        $this->get('/about')->assertSee('tel:+12832077007')->assertSee('/memberships');
        $this->get('/publications?category=fusion&lang=en')->assertSee('24525493');
        $this->get('/publications?from=2026-12-01')->assertDontSee('24525493');
        $this->get('/publications/zenodo-24525493?lang=en')->assertSee('Copy APA')->assertSee('@misc{')->assertSee('Copy DOI');
        $this->actingAs($this->owner());
        $this->post('/secure-control/save', ['kind' => 'memberships', 'slug' => 'indico', 'original' => 'me.memberships.indico', 'position' => 1, 'status' => 'published', 'en' => [
            'title' => 'CERN Indico', 'institution' => 'سيرن', 'standing' => 'Active', 'profile' => 'https://example.com', 'url' => 'https://example.com', 'classification' => 'Professional membership',
        ]])->assertSessionHasErrors('classification');
        $this->post('/secure-control/save', ['kind' => 'site', 'slug' => 'home', 'original' => 'me.site.home', 'position' => 1, 'status' => 'published', 'en' => ['title' => 'Owner', 'phone_visibility' => 'Hidden', 'email_visibility' => 'Hidden']])->assertSessionHasNoErrors();
        $this->get('/about?lang=en')->assertDontSee('tel:')->assertDontSee('mailto:');
        $this->post('/secure-control/save', ['kind' => 'research', 'slug' => 'repeat', 'position' => 1, 'status' => 'published', 'en' => ['title' => 'Duplicate', 'doi' => '10.5281/ZENODO.24525493']])->assertSessionHasErrors('doi');
    }

    public function test_rc641_polishes_shipped_copy_without_overwriting_edits_or_showing_home_credentials(): void
    {
        $this->artisan('personal:showcase')->assertSuccessful();
        $key = 'me.memberships.ieee-sight';
        $query = DB::table('content_blocks')->where('key', $key);
        $old = [
            'en' => 'Non-IEEE Member. Owner-reported registration; not an IEEE professional membership.',
            'ar' => 'مسجل بصفة غير عضو في IEEE، وفق إفادة المالك؛ ليست عضوية مهنية في IEEE.',
        ];
        $expected = [
            'en' => 'Registered with IEEE SIGHT as a non-IEEE member.',
            'ar' => 'مسجّل في مبادرة IEEE SIGHT بصفة مشارك من خارج عضوية IEEE.',
        ];
        foreach ((clone $query)->get() as $row) {
            $body = json_decode($row->body, true, 16, JSON_THROW_ON_ERROR);
            $body['summary'] = $old[$row->locale];
            DB::table('content_blocks')->where('id', $row->id)->update(['body' => json_encode($body, JSON_THROW_ON_ERROR)]);
        }
        $custom = DB::table('content_blocks')->where('key', 'me.memberships.indico')->where('locale', 'en')->first();
        $customBody = json_decode($custom->body, true, 16, JSON_THROW_ON_ERROR);
        $customBody['summary'] = 'An editorially revised registration summary.';
        DB::table('content_blocks')->where('id', $custom->id)->update(['body' => json_encode($customBody, JSON_THROW_ON_ERROR)]);
        $revisionCount = DB::table('personal_revisions')->count();
        $before = (clone $query)->get()->keyBy('id');
        $migration = require database_path('personal/2026_12_18_000004_polish_public_identity_copy.php');
        $migration->up();
        $migration->up();
        foreach ((clone $query)->get() as $row) {
            $original = $before[$row->id];
            $body = json_decode($original->body, true, 16, JSON_THROW_ON_ERROR);
            $body['summary'] = $expected[$row->locale];
            $this->assertSame($body, json_decode($row->body, true, 16, JSON_THROW_ON_ERROR));
            $this->assertSame($original->title, $row->title);
            $this->assertEquals($original->is_published, $row->is_published);
        }
        $this->assertSame($revisionCount, DB::table('personal_revisions')->count());
        $this->assertSame($customBody, json_decode(DB::table('content_blocks')->where('id', $custom->id)->value('body'), true, 16, JSON_THROW_ON_ERROR));
        foreach (['en', 'ar'] as $locale) {
            // Legacy studio configuration and featured records cannot restore the cards.
            $home = DB::table('content_blocks')->where('key', 'me.site.home')->where('locale', $locale)->first();
            $data = json_decode($home->body, true, 16, JSON_THROW_ON_ERROR);
            $data['sections'] = 'projects,research,achievements';
            DB::table('content_blocks')->where('id', $home->id)->update(['body' => json_encode($data, JSON_THROW_ON_ERROR)]);
            $this->get('/?lang='.$locale)->assertOk()->assertDontSee('achievements-tiles', false)
                ->assertDontSee('/verify/founder', false)->assertDontSee('/verify/systems', false)->assertDontSee('/verify/research', false);
            $this->get('/achievements?lang='.$locale)->assertOk();
            $this->get('/verify/founder?lang='.$locale)->assertOk();
            $this->get('/memberships?lang='.$locale)->assertOk()->assertSee($expected[$locale])->assertDontSee($old[$locale]);
        }
    }
}
