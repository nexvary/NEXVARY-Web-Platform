<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Support\Brand;
use App\Support\PublicLocales;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class SiteScanQueue
{
    public function enqueue(bool $probes): int
    {
        try {
            return Cache::lock('white-label-scan-enqueue', 10)->block(2, fn (): int => $this->create($probes));
        } catch (LockTimeoutException) {
            throw new ProviderUnavailable('Scan queue is busy. Retry shortly.');
        }
    }

    private function create(bool $probes): int
    {
        if (! app(SiteOwnership::class)->verified()) {
            throw new ProviderUnavailable('Verify ownership of the installation origin before network checks.');
        }
        if (DB::table('white_label_site_scans')->whereIn('status', ['queued', 'running'])->exists()) {
            throw new ProviderUnavailable('A network scan is already queued.');
        }
        $paths = ['/robots.txt', '/sitemap.xml'];
        foreach (array_keys(Brand::paths()) as $page) {
            foreach (Brand::locales($page) as $locale) {
                $paths[] = $page.PublicLocales::suffix($locale);
            }
        }
        $paths = array_slice($paths, 0, 24);
        if ($probes) {
            $paths = [...$paths, '/.env', '/.git/HEAD'];
        }

        return DB::table('white_label_site_scans')->insertGetId([
            'origin' => Brand::profile()['origin'], 'status' => 'queued', 'paths' => json_encode($paths, JSON_THROW_ON_ERROR),
            'results' => '[]', 'probes_authorized' => $probes, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function tick(): void
    {
        // Recover interrupted cron runs without silently retrying an unknown outbound request.
        DB::table('white_label_site_scans')->where('status', 'running')->where('updated_at', '<', now()->subMinutes(10))
            ->update(['status' => 'failed', 'error_code' => 'worker_interrupted', 'updated_at' => now()]);
        $scan = DB::table('white_label_site_scans')->where('status', 'queued')->orderBy('id')->first();
        if (! $scan || ! DB::table('white_label_site_scans')->where('id', $scan->id)->where('status', 'queued')->update(['status' => 'running', 'updated_at' => now()])) {
            return;
        }
        if ($scan->origin !== Brand::profile()['origin'] || ! app(SiteOwnership::class)->verified()) {
            $this->fail($scan->id, 'ownership_or_origin_changed');

            return;
        }
        $paths = json_decode($scan->paths, true, flags: JSON_THROW_ON_ERROR);
        $results = json_decode($scan->results, true, flags: JSON_THROW_ON_ERROR);
        $path = $paths[$scan->cursor];
        try {
            $url = $scan->origin.$path;
            $result = app(SafeSiteClient::class)->get($url, $scan->origin, $paths);
            $redirects = 0;
            while (in_array($result['status'], [301, 302, 303, 307, 308], true) && $redirects < 3) {
                $location = $result['headers']['location'];
                if (! is_string($location) || $location === '') {
                    throw new ProviderUnavailable('Redirect location missing.');
                }
                $url = str_starts_with($location, '/') && ! str_starts_with($location, '//') ? $scan->origin.$location : $location;
                $result = app(SafeSiteClient::class)->get($url, $scan->origin, $paths);
                $redirects++;
            }
            $checks = [['code' => 'http_success', 'passed' => $result['status'] === 200, 'severity' => 'warning'], ['code' => 'redirect_chain', 'passed' => $redirects < 3, 'severity' => 'warning']];
            $pagePath = parse_url($path, PHP_URL_PATH);
            if (array_key_exists($pagePath, Brand::paths())) {
                $checks[] = ['code' => 'html_content_type', 'passed' => str_contains(strtolower($result['headers']['content-type']), 'text/html'), 'severity' => 'warning'];
            }
            if (array_key_exists($pagePath, Brand::paths()) && str_contains(strtolower($result['headers']['content-type']), 'text/html')) {
                $checks = [...$checks, ...app(LocalSeoAudit::class)->inspect($result['body'], $url, $scan->origin, Brand::locales($pagePath))];
                foreach (['content-security-policy', 'strict-transport-security', 'x-content-type-options', 'referrer-policy'] as $header) {
                    $checks[] = ['code' => 'header_'.$header, 'passed' => $result['headers'][$header] !== '', 'severity' => 'warning'];
                }
                $html = new \DOMDocument;
                $html->loadHTML($result['body'] ?: '<html></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                $robots = $result['headers']['x-robots-tag'];
                foreach ((new \DOMXPath($html))->query('//meta[@name="robots" or @name="googlebot"]') as $meta) {
                    $robots .= ' '.$meta->getAttribute('content');
                }
                $checks[] = ['code' => 'robots_indexable', 'passed' => ! preg_match('/noindex|none/i', $robots), 'severity' => 'info'];
            }
            if ($path === '/sitemap.xml') {
                $document = new \DOMDocument;
                $valid = $result['body'] !== '' && $document->loadXML($result['body'], LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                $checks[] = ['code' => 'sitemap_xml', 'passed' => $valid && in_array($document->documentElement?->localName, ['urlset', 'sitemapindex'], true), 'severity' => 'warning'];
            }
            if (in_array($path, ['/.env', '/.git/HEAD'], true)) {
                $exposed = $result['status'] === 200 && ($path === '/.env' ? (bool) preg_match('/^(APP_KEY|DB_PASSWORD|APP_ENV)=/m', $result['body']) : str_starts_with(trim($result['body']), 'ref: refs/'));
                $checks = [['code' => 'sensitive_file_not_exposed', 'passed' => ! $exposed, 'severity' => 'high']];
                if ($exposed) {
                    app(SecurityAlerts::class)->raise('sensitive_file_exposure', 'high', $path);
                }
            }
            // No fetched body, response headers, secret values or redirect query strings are persisted.
            $results[] = ['path' => $path, 'status' => $result['status'], 'redirects' => $redirects, 'response_ms' => $result['response_ms'], 'checks' => $checks];
            DB::table('white_label_site_scans')->where('id', $scan->id)->update([
                'cursor' => $scan->cursor + 1, 'status' => $scan->cursor + 1 >= count($paths) ? 'completed' : 'queued',
                'results' => json_encode($results, JSON_THROW_ON_ERROR), 'updated_at' => now(),
            ]);
        } catch (ProviderUnavailable|ConnectionException) {
            $this->fail($scan->id, 'scope_network_or_response_rejected');
        }
    }

    private function fail(int $id, string $code): void
    {
        DB::table('white_label_site_scans')->where('id', $id)->update(['status' => 'failed', 'error_code' => $code, 'updated_at' => now()]);
        app(SecurityAlerts::class)->raise('security_scan_failure', 'warning', (string) $id);
    }
}
