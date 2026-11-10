<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\WhiteLabel\SiteOwnership;
use App\Support\Brand;
use App\Support\PublicIndexing;
use App\Support\PublicLocales;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class WhiteLabelSurface
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Brand::enabled()) {
            return $next($request);
        }
        $profile = Brand::profile();
        config(['app.name' => $profile['name']]);
        $path = $request->getPathInfo();
        $admin = '/'.trim((string) config('nexvary.admin_prefix'), '/');
        $auth = '/'.trim((string) config('fortify.prefix'), '/');
        if (str_starts_with($path, $admin.'/') || $path === $admin || str_starts_with($path, $auth.'/')
            || str_starts_with($path, '/brand-assets/') || $path === '/health' || str_starts_with($path, '/locale/')) {
            // Product integrations and the company release channel are not portable.
            abort_if($request->is(trim($admin, '/').'/updates*', trim($admin, '/').'/deployments*', trim($admin, '/').'/safescan*', trim($admin, '/').'/our-work*'), 404);
            if ($request->isMethod('GET') && in_array($path, [$admin.'/settings', $admin.'/content', $admin.'/languages'], true)) {
                return redirect($admin.'/branding');
            }

            return $next($request);
        }
        if ($path === SiteOwnership::PATH) {
            $token = DB::table('site_settings')->where('key', 'white_label.ownership_token')->value('value');
            abort_unless(is_string($token) && $token !== '', 404);

            return response($token, 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
        }
        if ($path === '/robots.txt') {
            $body = PublicIndexing::enabled() ? "User-agent: *\nDisallow: {$admin}\nDisallow: {$auth}\nDisallow: /health\nSitemap: {$profile['origin']}/sitemap.xml\n" : "User-agent: *\nDisallow: /\n";

            return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }
        if ($path === '/.well-known/security.txt') {
            abort_if($profile['email'] === '', 404);

            return response('Contact: mailto:'.$profile['email']."\nCanonical: ".$profile['origin'].'/.well-known/security.txt'."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }
        if ($path === '/sitemap.xml') {
            $items = '';
            if (PublicIndexing::enabled()) {
                foreach (Brand::paths() as $url => $labels) {
                    foreach (Brand::locales($url) as $locale) {
                        $items .= '<url><loc>'.e($profile['origin'].$url.PublicLocales::suffix($locale)).'</loc></url>';
                    }
                }
            }

            return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$items.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
        }
        abort_unless(array_key_exists($path, Brand::paths()), 404);
        $locale = $request->query('lang', 'en');
        $locale = is_string($locale) ? $locale : 'en';
        if (! in_array($locale, Brand::locales($path), true)) {
            return redirect($path);
        }
        app()->setLocale($locale);
        // Existing contact POST keeps validation, persistence and throttling.
        if ($request->isMethod('POST') && $path === '/contact') {
            return $next($request);
        }
        abort_unless($request->isMethod('GET') || $request->isMethod('HEAD'), 405);

        return response()->view('white-label.page', ['brand' => $profile, 'page' => Brand::page($path, $locale), 'path' => $path, 'locale' => $locale]);
    }
}
