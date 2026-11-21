<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ResearchPublication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

final class ResearchPublicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_landing_page_is_bilingual_and_the_initial_draft_is_private(): void
    {
        $this->get('/research')->assertOk()->assertSee('dir="ltr"', false)->assertSee('Research & Intelligence');
        $this->get('/research?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('الأبحاث والاستخبارات التقنية');
        $this->get('/research/future-of-unmanned-aviation')->assertNotFound();
        $this->get('/research/future-of-unmanned-aviation/cover')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('future-of-unmanned-aviation');
        $this->assertDatabaseHas('research_publications', ['slug' => 'future-of-unmanned-aviation', 'status' => 'draft']);
    }

    public function test_publications_are_filterable_and_render_plain_text_safely(): void
    {
        ResearchPublication::create([
            'slug' => 'visual-review', 'locale' => 'en', 'category' => 'vision', 'featured' => true,
            'status' => 'published', 'title' => 'Visual review', 'summary' => 'Research summary',
            'published_at' => now()->subDay(),
            'details' => ['body' => '<script>alert(1)</script>', 'tags' => ['imaging']],
        ]);
        $this->get('/research?q=Visual&category=vision&tag=imaging&featured=1')->assertOk()->assertSee('Visual review');
        $this->get('/research?q=Visual&category=uas')->assertOk()->assertDontSee('Visual review');
        $this->get('/research/visual-review')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/research/visual-review?lang=ar')->assertRedirect(url('/research/visual-review'));
        config(['white-label.enabled' => true]);
        $this->get('/research')->assertOk()->assertDontSee('NEXVARY Research & Intelligence');
        $this->get('/research/visual-review')->assertNotFound();
    }

    public function test_editor_requires_admin_and_rejects_dangerous_references_and_uploads(): void
    {
        $this->post('/secure-control/research')->assertRedirect();
        $owner = User::query()->create([
            'name' => 'Research Editor', 'email' => 'editor@example.test',
            'password' => 'research-test-password', 'email_verified_at' => now(), 'is_admin' => true, 'role' => 'owner',
        ]);
        $this->actingAs($owner)->get('/secure-control/research')->assertOk()->assertSee('Research management');
        $data = [
            'slug' => 'editor-test', 'locale' => 'en', 'title' => 'Draft', 'summary' => 'Summary',
            'category' => 'uas', 'status' => 'draft', 'details' => ['body' => 'Draft text'],
        ];
        $this->post('/secure-control/research', [
            ...$data, 'cover' => UploadedFile::fake()->create('sample.svg', 1, 'image/svg+xml'),
        ])->assertSessionHasErrors('cover');
        $this->post('/secure-control/research', [
            ...$data, 'sources_text' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('sources.0');
        $this->post('/secure-control/research', $data)->assertRedirect();
        $this->assertDatabaseHas('research_publications', ['slug' => 'editor-test', 'status' => 'draft']);
        config(['white-label.enabled' => true]);
        $this->get('/secure-control/research')->assertNotFound();
    }
}
