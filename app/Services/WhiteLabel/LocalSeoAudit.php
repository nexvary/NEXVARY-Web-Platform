<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Support\Brand;
use App\Support\PublicIndexing;
use App\Support\PublicLocales;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;

/** Audits rendered installation content only; never fetches a caller-supplied URL. */
final class LocalSeoAudit
{
    public function run(): int
    {
        abort_unless(Brand::enabled(), 403);
        $brand = Brand::profile();
        $pages = [];
        $titles = [];
        $descriptions = [];
        foreach (array_keys(Brand::paths()) as $path) {
            foreach (Brand::locales($path) as $locale) {
                $page = Brand::page($path, $locale);
                $url = $brand['origin'].$path.PublicLocales::suffix($locale);
                $html = $this->render($brand, $page, $path, $locale);
                $checks = $this->inspect($html, $url, $brand['origin'], Brand::locales($path));
                $title = mb_strtolower(trim($page['title']));
                $description = mb_strtolower(trim($page['description']));
                $checks[] = $this->check('unique_title', ! isset($titles[$title]), 'content', 'Use a unique page title.');
                $checks[] = $this->check('unique_description', ! isset($descriptions[$description]), 'content', 'Use a unique page description.');
                $titles[$title] = true;
                $descriptions[$description] = true;
                $checks[] = $this->check('indexing_enabled', PublicIndexing::enabled(), 'indexability', 'Review content before explicitly enabling indexing. Noindex is expected for a new installation.');
                $pages[] = ['url' => $url, 'locale' => $locale, 'checks' => $checks];
            }
        }
        $all = array_merge(...array_column($pages, 'checks'));
        $scores = [];
        foreach (['technical', 'content', 'indexability'] as $category) {
            $checks = array_values(array_filter($all, fn (array $check): bool => $check['category'] === $category));
            $scores[$category] = $this->score($checks);
        }
        $scores['overall'] = $this->score($all);
        $scores['performance'] = null;

        return DB::table('white_label_seo_audits')->insertGetId([
            'scores' => json_encode($scores, JSON_THROW_ON_ERROR),
            'pages' => json_encode($pages, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
        ]);
    }

    private function render(array $brand, array $page, string $path, string $locale): string
    {
        $previous = app()->getLocale();
        try {
            app()->setLocale($locale);

            return view('white-label.page', [...compact('brand', 'page', 'path', 'locale'), 'errors' => new ViewErrorBag])->render();
        } finally {
            app()->setLocale($previous);
        }
    }

    public function inspect(string $html, string $url, string $origin, array $locales): array
    {
        $document = new DOMDocument;
        // NONET prevents external resource loading; HTML parsing does not execute scripts.
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $title = $xpath->query('//title');
        $description = $xpath->query('//meta[@name="description"]');
        $canonical = $xpath->query('//link[@rel="canonical"]');
        $checks = [
            $this->check('title', $title->length === 1 && mb_strlen(trim($title->item(0)?->textContent ?? '')) >= 10 && mb_strlen(trim($title->item(0)?->textContent ?? '')) <= 160, 'content', 'Provide one descriptive title of 10–160 characters.'),
            $this->check('description', $description->length === 1 && mb_strlen(trim($description->item(0)?->getAttribute('content') ?? '')) >= 20 && mb_strlen(trim($description->item(0)?->getAttribute('content') ?? '')) <= 400, 'content', 'Provide one description of 20–400 characters.'),
            $this->check('canonical', $canonical->length === 1 && $canonical->item(0)?->getAttribute('href') === $url, 'indexability', 'Match the canonical URL to this page and language.'),
            $this->check('heading', $xpath->query('//h1')->length === 1 && trim($xpath->evaluate('string(//h1)')) !== '', 'content', 'Provide one nonempty primary heading.'),
            $this->check('image_alt', $xpath->query('//img[not(@alt)]')->length === 0, 'content', 'Add alt attributes; empty alt is permitted for decorative images.'),
            $this->check('viewport', $xpath->query('//meta[@name="viewport"]')->length === 1, 'technical', 'Include a responsive viewport declaration.'),
        ];
        $alternates = [];
        foreach ($xpath->query('//link[@rel="alternate"][@hreflang]') as $link) {
            $alternates[$link->getAttribute('hreflang')] = $link->getAttribute('href');
        }
        $validAlternates = true;
        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        foreach ($locales as $locale) {
            $validAlternates = $validAlternates && ($alternates[$locale] ?? null) === $origin.$path.PublicLocales::suffix($locale);
        }
        $previous = 0;
        $hierarchy = true;
        foreach ($xpath->query('//h1|//h2|//h3|//h4|//h5|//h6') as $heading) {
            $level = (int) substr($heading->nodeName, 1);
            $hierarchy = $hierarchy && $level <= $previous + 1;
            $previous = $level;
        }
        $checks[] = $this->check('heading_hierarchy', $hierarchy, 'content', 'Avoid skipping heading levels.');
        $checks[] = $this->check('hreflang', $validAlternates, 'indexability', 'Advertise only saved translations with matching canonical URLs.');
        $validSchema = false;
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
            $data = json_decode($script->textContent, true);
            $validSchema = $validSchema || (is_array($data) && ($data['@type'] ?? null) === 'Organization' && ($data['url'] ?? null) === $origin.'/');
        }
        $checks[] = $this->check('organization_schema', $validSchema, 'technical', 'Provide valid Organization JSON-LD with this installation URL. This is not full schema.org validation.');
        $known = array_keys(Brand::paths());
        $broken = [];
        foreach ($xpath->query('//a[@href]') as $link) {
            $href = $link->getAttribute('href');
            if (str_starts_with($href, '/') && ! str_starts_with($href, '//')) {
                $target = parse_url($href, PHP_URL_PATH);
                if (! in_array($target, $known, true)) {
                    $broken[] = $target;
                }
            }
        }
        $checks[] = $this->check('internal_routes', $broken === [], 'technical', 'Link to a registered public page. External URLs and HTTP availability are not tested.');

        return $checks;
    }

    private function check(string $code, bool $passed, string $category, string $recommendation): array
    {
        return compact('code', 'passed', 'category', 'recommendation');
    }

    private function score(array $checks): ?int
    {
        return $checks === [] ? null : (int) round(100 * count(array_filter($checks, fn (array $check): bool => $check['passed'])) / count($checks));
    }
}
