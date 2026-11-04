<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\PublicLocales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        // Public URLs have a deterministic language, independent of session history.
        // Public languages require complete, shipped translation catalogs.
        if ($request->routeIs('home', 'services', 'apps', 'safescan', 'about', 'contact',
            'privacy', 'terms', 'contact.store', 'corporate.*', 'our-work.*')) {
            // Consolidate legacy English aliases while retaining tracking queries.
            if ($request->isMethod('GET') && $request->query('lang') === 'en') {
                return redirect($request->fullUrlWithoutQuery('lang'), 301);
            }

            $locale = $request->query('lang', 'en');
            $locale = is_string($locale) ? $locale : 'en';
            $available = PublicLocales::forPath($request->getPathInfo());
            if (array_key_exists($locale, PublicLocales::labels()) && ! in_array($locale, $available, true)) {
                return redirect($request->fullUrlWithoutQuery('lang'));
            }
            app()->setLocale(in_array($locale, $available, true) ? $locale : 'en');

            return $next($request);
        }

        $allowed = config('nexvary.languages', ['en']);
        $requested = (string) $request->query('lang', '');

        if ($requested !== '' && in_array($requested, $allowed, true)) {
            $request->session()->put('locale', $requested);
        }

        $locale = (string) $request->session()->get('locale', config('app.locale', 'en'));

        if (! in_array($locale, $allowed, true)) {
            $locale = 'en';
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
