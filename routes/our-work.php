<?php

declare(strict_types=1);

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

$distributionModes = ['download', 'showcase', 'request', 'internal', 'coming_soon'];

Route::get('/our-work', function () {
    $apps = Schema::hasTable('portfolio_apps')
        ? DB::table('portfolio_apps')->where('is_published', true)->where('visibility', 'public')->orderByDesc('published_at')->orderByDesc('id')->get()
        : collect();

    return Inertia::render('our-work/index', ['apps' => $apps]);
})->name('our-work.index');

Route::get('/our-work/{slug}', function (string $slug) {
    abort_unless(Schema::hasTable('portfolio_apps'), 404);
    $app = DB::table('portfolio_apps')->where('slug', $slug)->where('is_published', true)->where('visibility', 'public')->first();
    abort_if($app === null, 404);

    $app->screenshots = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($app->screenshots ?? '')) ?: [])));
    $app->features = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($app->features ?? '')) ?: [])));
    $app->can_download = $app->distribution_mode === 'download' && (bool) $app->download_enabled && filled($app->apk_url);

    return Inertia::render('our-work/show', ['app' => $app]);
})->where('slug', '[a-z0-9-]+')->name('our-work.show');

Route::get('/our-work/{slug}/download', function (string $slug): RedirectResponse {
    // Curated projects remain introduction-only even if an old DB row enables delivery.
    abort_if(array_key_exists($slug, config('project-showcase', [])), 404);
    abort_unless(Schema::hasTable('portfolio_apps'), 404);
    $app = DB::table('portfolio_apps')->where('slug', $slug)->where('is_published', true)->where('visibility', 'public')->first([
        'id', 'apk_url', 'distribution_mode', 'download_enabled',
    ]);

    abort_if(
        $app === null
        || $app->distribution_mode !== 'download'
        || (bool) $app->download_enabled !== true
        || blank($app->apk_url),
        404,
    );

    DB::table('portfolio_apps')->where('id', $app->id)->increment('downloads');

    return redirect()->away((string) $app->apk_url);
})->where('slug', '[a-z0-9-]+')->middleware('throttle:60,1')->name('our-work.download');

Route::prefix(config('nexvary.admin_prefix'))
    ->middleware(['auth', 'verified', 'admin', 'throttle:admin', 'audit.admin'])
    ->group(function () use ($distributionModes): void {
        Route::get('/our-work', function () {
            $apps = Schema::hasTable('portfolio_apps')
                ? DB::table('portfolio_apps')->orderByDesc('id')->get()
                : collect();

            return Inertia::render('admin/our-work', ['apps' => $apps]);
        })->name('admin.our-work');

        Route::post('/our-work', function (Request $request) use ($distributionModes): RedirectResponse {
            abort_unless(in_array($request->user()?->role, ['admin', 'owner'], true), 403);
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:180'],
                'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/', Rule::unique('portfolio_apps', 'slug')],
                'tagline' => ['nullable', 'string', 'max:255'],
                'summary' => ['required', 'string', 'max:2000'],
                'description' => ['nullable', 'string', 'max:20000'],
                'platform' => ['required', Rule::in(['Android', 'Windows', 'Web', 'Linux', 'Cross-platform'])],
                'category' => ['nullable', 'string', 'max:100'],
                'version' => ['nullable', 'string', 'max:50'],
                'apk_url' => ['nullable', 'url:https', 'max:500'],
                'apk_size' => ['nullable', 'string', 'max:50'],
                'sha256' => ['nullable', 'regex:/^[a-fA-F0-9]{64}$/'],
                'icon_url' => ['nullable', 'url:https', 'max:500'],
                'screenshots' => ['nullable', 'string', 'max:8000'],
                'features' => ['nullable', 'string', 'max:12000'],
                'changelog' => ['nullable', 'string', 'max:12000'],
                'distribution_mode' => ['required', Rule::in($distributionModes)],
                'download_enabled' => ['required', 'boolean'],
                'request_url' => ['nullable', 'url:https', 'max:500'],
                'availability_note' => ['nullable', 'string', 'max:500'],
                'lifecycle_status' => ['required', Rule::in(['Available', 'Beta', 'In Development', 'Private Preview', 'Internal'])],
                'visibility' => ['required', Rule::in(['public', 'private', 'internal'])],
                'website_url' => ['nullable', 'url:https', 'max:500'],
                'repository_url' => ['nullable', 'url:https', 'regex:/^https:\/\/github\.com\//i', 'max:500'],
                'repository_branch' => ['required', 'string', 'max:120'],
                'technologies' => ['nullable', 'array', 'max:30'],
                'technologies.*' => ['string', 'min:1', 'max:80', 'distinct'],
                'health_url' => ['nullable', 'url:https', 'max:500'],
                'deploy_provider' => ['nullable', Rule::in(['coolify', 'cpanel', 'manual'])],
                'coolify_resource_uuid' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9._-]+$/'],
                'publish_to_website' => ['required', 'boolean'],
                'is_published' => ['required', 'boolean'],
            ]);

            if ($validated['distribution_mode'] !== 'download') {
                $validated['download_enabled'] = false;
            }
            if ($validated['visibility'] !== 'public') {
                $validated['is_published'] = false;
            }
            $validated['technologies'] = filled($validated['technologies'] ?? null)
                ? json_encode(array_values($validated['technologies']), JSON_THROW_ON_ERROR)
                : null;

            $validated['published_at'] = $validated['is_published'] ? now() : null;
            $validated['created_at'] = now();
            $validated['updated_at'] = now();
            DB::table('portfolio_apps')->insert($validated);

            return back()->with('success', 'Application page created.');
        })->name('admin.our-work.store');

        Route::post('/our-work/{app}', function (Request $request, int $app) use ($distributionModes): RedirectResponse {
            abort_unless(in_array($request->user()?->role, ['admin', 'owner'], true), 403);
            $existing = DB::table('portfolio_apps')->where('id', $app)->first(['id', 'slug', 'published_at']);
            abort_if($existing === null, 404);

            $validated = $request->validate([
                'name' => ['required', 'string', 'max:180'],
                'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/', Rule::unique('portfolio_apps', 'slug')->ignore($app)],
                'tagline' => ['nullable', 'string', 'max:255'],
                'summary' => ['required', 'string', 'max:2000'],
                'description' => ['nullable', 'string', 'max:20000'],
                'platform' => ['required', Rule::in(['Android', 'Windows', 'Web', 'Linux', 'Cross-platform'])],
                'category' => ['nullable', 'string', 'max:100'],
                'version' => ['nullable', 'string', 'max:50'],
                'apk_url' => ['nullable', 'url:https', 'max:500'],
                'apk_size' => ['nullable', 'string', 'max:50'],
                'sha256' => ['nullable', 'regex:/^[a-fA-F0-9]{64}$/'],
                'icon_url' => ['nullable', 'url:https', 'max:500'],
                'screenshots' => ['nullable', 'string', 'max:8000'],
                'features' => ['nullable', 'string', 'max:12000'],
                'changelog' => ['nullable', 'string', 'max:12000'],
                'distribution_mode' => ['required', Rule::in($distributionModes)],
                'download_enabled' => ['required', 'boolean'],
                'request_url' => ['nullable', 'url:https', 'max:500'],
                'availability_note' => ['nullable', 'string', 'max:500'],
                'lifecycle_status' => ['required', Rule::in(['Available', 'Beta', 'In Development', 'Private Preview', 'Internal'])],
                'visibility' => ['required', Rule::in(['public', 'private', 'internal'])],
                'website_url' => ['nullable', 'url:https', 'max:500'],
                'repository_url' => ['nullable', 'url:https', 'regex:/^https:\/\/github\.com\//i', 'max:500'],
                'repository_branch' => ['required', 'string', 'max:120'],
                'technologies' => ['nullable', 'array', 'max:30'],
                'technologies.*' => ['string', 'min:1', 'max:80', 'distinct'],
                'health_url' => ['nullable', 'url:https', 'max:500'],
                'deploy_provider' => ['nullable', Rule::in(['coolify', 'cpanel', 'manual'])],
                'coolify_resource_uuid' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9._-]+$/'],
                'publish_to_website' => ['required', 'boolean'],
                'is_published' => ['required', 'boolean'],
            ]);

            if ($validated['distribution_mode'] !== 'download') {
                $validated['download_enabled'] = false;
            }
            if ($validated['visibility'] !== 'public') {
                $validated['is_published'] = false;
            }
            $validated['technologies'] = filled($validated['technologies'] ?? null)
                ? json_encode(array_values($validated['technologies']), JSON_THROW_ON_ERROR)
                : null;

            $validated['published_at'] = $validated['is_published'] ? ($existing->published_at ?: now()) : null;
            $validated['updated_at'] = now();
            DB::table('portfolio_apps')->where('id', $app)->update($validated);

            return back()->with('success', 'Application page updated.');
        })->name('admin.our-work.update');

        Route::delete('/our-work/{app}', function (Request $request, int $app): RedirectResponse {
            abort_unless($request->user()?->role === 'owner', 403);
            DB::table('portfolio_apps')->where('id', $app)->delete();

            return back()->with('success', 'Application page deleted.');
        })->name('admin.our-work.destroy');
    });
