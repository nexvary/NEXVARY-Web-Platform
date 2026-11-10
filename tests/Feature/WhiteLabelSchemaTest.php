<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WhiteLabelSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['white-label.enabled' => true, 'white-label.name' => 'Atlas Systems', 'white-label.origin' => 'https://atlas.example']);
    }

    private function owner(): User
    {
        return User::query()->create(['name' => 'Owner', 'email' => 'owner@atlas.example', 'password' => 'example-password-1234', 'is_admin' => true, 'role' => 'owner', 'email_verified_at' => now()]);
    }

    public function test_faq_is_visible_matches_jsonld_and_cannot_inject_scripts(): void
    {
        $this->actingAs($this->owner())->post('/secure-control/structured-data', ['path' => '/services', 'locale' => 'ar', 'type' => 'FAQPage', 'truthful' => '1', 'faq' => [['question' => 'What is this?', 'answer' => '</script><script>alert(1)</script>']]])->assertSessionHasNoErrors();
        $response = $this->get('/services?lang=ar')->assertOk()->assertSee('What is this?')->assertSee('&lt;/script&gt;&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        preg_match_all('~<script type="application/ld\\+json"[^>]*>(.*?)</script>~s', $response->getContent(), $matches);
        $schemas = array_map(fn ($json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
        $faq = array_values(array_filter($schemas, fn ($schema) => $schema['@type'] === 'FAQPage'))[0];
        $this->assertSame('https://atlas.example/services?lang=ar', $faq['url']);
        $this->assertSame('</script><script>alert(1)</script>', $faq['mainEntity'][0]['acceptedAnswer']['text']);
        $this->get('/services')->assertDontSee('What is this?');
    }

    public function test_unsupported_ratings_false_confirmation_and_incomplete_article_are_rejected(): void
    {
        $this->actingAs($this->owner())->post('/secure-control/structured-data', ['path' => '/', 'locale' => 'en', 'type' => 'AggregateRating', 'truthful' => '1'])->assertSessionHasErrors('type');
        $this->post('/secure-control/structured-data', ['path' => '/', 'locale' => 'en', 'type' => 'Article', 'truthful' => '1', 'name' => 'A title', 'description' => 'Description'])->assertSessionHasErrors(['author', 'published']);
        $this->post('/secure-control/structured-data', ['path' => '/', 'locale' => 'en', 'type' => 'BreadcrumbList'])->assertSessionHasErrors('truthful');
    }

    public function test_breadcrumbs_use_installation_identity_and_can_be_removed(): void
    {
        $this->actingAs($this->owner())->post('/secure-control/structured-data', ['path' => '/about', 'locale' => 'en', 'type' => 'BreadcrumbList', 'truthful' => '1'])->assertSessionHasNoErrors();
        $this->get('/about')->assertSee('BreadcrumbList')->assertDontSee('nexvary.com');
        $this->post('/secure-control/structured-data', ['path' => '/about', 'locale' => 'en', 'type' => 'remove', 'truthful' => '1'])->assertSessionHasNoErrors();
        $this->get('/about')->assertDontSee('BreadcrumbList');
    }
}
