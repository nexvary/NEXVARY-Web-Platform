<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        // Public URLs have a deterministic language, independent of session history.
        // Only English and Arabic have translated public templates.
        if ($request->routeIs('home', 'services', 'apps', 'safescan', 'about', 'contact',
            'privacy', 'terms', 'corporate.*', 'our-work.*')) {
            // Consolidate legacy English aliases while retaining tracking queries.
            if ($request->isMethod('GET') && $request->query('lang') === 'en') {
                return redirect($request->fullUrlWithoutQuery('lang'), 301);
            }

            app()->setLocale($request->query('lang') === 'ar' ? 'ar' : 'en');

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
