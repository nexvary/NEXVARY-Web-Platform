<?php

declare(strict_types=1);

use App\Support\DevelopmentShowcase;
use App\Support\PublicIndexing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

Route::get('/', fn () => view('public.home'))->name('home');
Route::get('/services', fn () => view('public.services'))->name('services');
Route::get('/apps', fn () => view('public.apps'))->name('apps');
Route::get('/safescan', fn () => view('public.safescan'))->name('safescan');
Route::get('/about', fn () => view('public.about'))->name('about');
Route::get('/contact', fn () => view('public.contact'))->name('contact');
Route::get('/privacy', fn () => view('public.privacy'))->name('privacy');
Route::get('/terms', fn () => view('public.terms'))->name('terms');

foreach (['research', 'cybersecurity', 'artificial-intelligence'] as $page) {
    Route::get('/'.$page, fn () => view('public.discipline', ['discipline' => $page]))->name('corporate.'.$page);
}

Route::post('/contact', function (Request $request): RedirectResponse {
    if (filled($request->input('website'))) {
        return back()->with('contact_success', true);
    }

    $validated = $request->validate([
        'name' => ['required', 'string', 'max:120'],
        'email' => ['required', 'email:rfc', 'max:255'],
        'phone' => ['nullable', 'string', 'max:40'],
        'company' => ['nullable', 'string', 'max:160'],
        'country' => ['nullable', 'string', 'max:100'],
        'reason' => ['required', Rule::in(['general', 'cybersecurity', 'tscm', 'forensics', 'privacy', 'partnership', 'support', 'other'])],
        'preferred_contact' => ['required', Rule::in(['email', 'phone', 'whatsapp'])],
        'message' => ['required', 'string', 'min:10', 'max:5000'],
    ]);

    $key = (string) config('app.key', 'nexvary-contact');
    DB::table('contact_requests')->insert([
        ...$validated,
        'locale' => app()->getLocale(),
        'status' => 'new',
        'ip_hash' => $request->ip() ? hash_hmac('sha256', $request->ip(), $key) : null,
        'user_agent_hash' => $request->userAgent() ? hash_hmac('sha256', $request->userAgent(), $key) : null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return back()->with('contact_success', true);
})->middleware('throttle:10,1')->name('contact.store');

Route::get('/our-work', function () {
    $development = DevelopmentShowcase::projects();
    $apps = Schema::hasTable('portfolio_apps')
        ? DB::table('portfolio_apps')->where('is_published', true)->whereNotIn('slug', $development->keys())->orderByDesc('published_at')->orderByDesc('id')->get()
        : collect();

    return view('public.our-work.index', ['apps' => $development->values()->concat($apps)]);
})->name('our-work.index');

Route::get('/our-work/{slug}', function (string $slug) {
    if ($project = DevelopmentShowcase::projects()->get($slug)) {
        return view('public.our-work.show', ['app' => $project]);
    }
    abort_unless(Schema::hasTable('portfolio_apps'), 404);
    $app = DB::table('portfolio_apps')->where('slug', $slug)->where('is_published', true)->first();
    abort_if($app === null, 404);

    $app->screenshots = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($app->screenshots ?? '')) ?: [])));
    $app->features = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($app->features ?? '')) ?: [])));
    $app->can_download = $app->distribution_mode === 'download' && (bool) $app->download_enabled && filled($app->apk_url);

    return view('public.our-work.show', ['app' => $app]);
})->where('slug', '[a-z0-9-]+')->name('our-work.show');

Route::get('/sitemap.xml', function (): Response {
    if (! PublicIndexing::enabled()) {
        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"/>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    $urls = ['/', '/services', '/our-work', '/apps', '/safescan', '/about', '/contact', '/privacy', '/terms', '/research', '/cybersecurity', '/artificial-intelligence'];
    foreach (array_keys(config('project-showcase', [])) as $slug) {
        $urls[] = '/our-work/'.$slug;
    }

    if (Schema::hasTable('portfolio_apps')) {
        foreach (DB::table('portfolio_apps')->where('is_published', true)->orderBy('id')->pluck('slug') as $slug) {
            $urls[] = '/our-work/'.$slug;
        }
    }

    // Every indexable language URL advertises the same reciprocal alternate set.
    $items = collect($urls)->unique()->filter(
        fn (string $path): bool => ! str_starts_with($path, '/our-work/')
            || preg_match('~^/our-work/[a-z0-9-]+$~D', $path) === 1
    )->map(function (string $path): string {
        $en = 'https://nexvary.com'.$path;
        $ar = $en.'?lang=ar';
        $alternates = '<xhtml:link rel="alternate" hreflang="en" href="'.e($en).'"/>'
            .'<xhtml:link rel="alternate" hreflang="ar" href="'.e($ar).'"/>'
            .'<xhtml:link rel="alternate" hreflang="x-default" href="'.e($en).'"/>';

        return '<url><loc>'.e($en).'</loc>'.$alternates.'</url>'
            .'<url><loc>'.e($ar).'</loc>'.$alternates.'</url>';
    })->implode('');
    $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'.$items.'</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');
