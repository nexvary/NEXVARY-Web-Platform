<?php

declare(strict_types=1);

use App\Http\Controllers\ChangeOwnPasswordController;
use App\Http\Controllers\MailCenter\ServerStatusController;
use App\Http\Controllers\ResearchController;
use App\Http\Controllers\ShortLinkController;
use App\Models\ResearchPublication;
use App\Models\ShortLink;
use App\Support\PublicIndexing;
use App\Support\PublicLocales;
use App\Support\ReleaseUpdater;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

Route::post('/locale/{locale}', function (Request $request, string $locale): RedirectResponse {
    abort_unless(in_array($locale, config('nexvary.languages', ['en']), true), 404);
    $request->session()->put('locale', $locale);

    return back();
})->middleware('throttle:locale')->name('locale.update');

Route::get('/health', fn () => response()->json(['status' => 'ok']))
    ->middleware('throttle:public-health')
    ->name('health.public');

if (config('nexvary.edition') === 'website') {
    Route::permanentRedirect('/orcid', 'https://orcid.org/0009-0004-6718-2360')
        ->name('redirect.orcid');
}

Route::get('/robots.txt', function (): Response {
    $admin = trim((string) config('nexvary.admin_prefix'), '/');
    $allowIndexing = config('nexvary.edition') === 'website' && PublicIndexing::enabled();
    $auth = trim((string) config('fortify.prefix', 'secure-access'), '/');
    $body = $allowIndexing
        ? "User-agent: *\nDisallow: /{$admin}\nDisallow: /{$auth}\nDisallow: /health\nSitemap: https://nexvary.com/sitemap.xml\n"
        : "User-agent: *\nDisallow: /\n";

    return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');

if (config('nexvary.edition') === 'website') {
    Route::get('/.well-known/security.txt', function (): Response {
        $body = implode("\n", [
            'Contact: mailto:info@nexvary.com',
            'Canonical: https://nexvary.com/.well-known/security.txt',
            'Preferred-Languages: en, ar',
            'Policy: https://nexvary.com/about',
            '',
        ]);

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    })->name('security.txt');
}

if (config('nexvary.edition') === 'mail-center') {
    Route::get('/', fn () => to_route('admin.dashboard'));
}

Route::prefix(config('nexvary.admin_prefix'))
    ->middleware(['auth', 'verified', 'admin', 'throttle:admin', 'audit.admin'])
    ->group(function (): void {
        Route::get('/', function (Request $request) {
            if (config('nexvary.edition') === 'mail-center') {
                return to_route($request->user()->can('manage-mail-center') ? 'admin.mail-center.dashboard' : 'admin.security');
            }

            $hasAuditTable = Schema::hasTable('security_audit_events');
            $auditCount = $hasAuditTable ? DB::table('security_audit_events')->count() : 0;
            $recentAudit = $hasAuditTable
                ? DB::table('security_audit_events')->latest('created_at')->limit(8)->get(['id', 'event', 'method', 'route', 'created_at'])->map(fn (object $row): array => [
                    'id' => (string) $row->id,
                    'event' => (string) $row->event,
                    'method' => (string) $row->method,
                    'route' => (string) $row->route,
                    'created_at' => (string) $row->created_at,
                ])
                : collect();

            return Inertia::render('admin/dashboard', [
                'security' => [
                    'mfa_enabled' => filled($request->user()?->two_factor_secret),
                    'email_verified' => $request->user()?->hasVerifiedEmail() ?? false,
                    'audit_events' => $auditCount,
                    'csp_nonce' => true,
                    'private_cache_control' => true,
                    'shared_hosting_mode' => true,
                ],
                'recentAudit' => $recentAudit,
            ]);
        })->name('admin.dashboard');

        if (config('nexvary.edition') === 'website') {
            Route::get('/research', [ResearchController::class, 'manage'])->name('admin.research');
            Route::post('/research', [ResearchController::class, 'save'])->name('admin.research.save');
        }

        Route::get('/audit', function () {
            $events = Schema::hasTable('security_audit_events')
                ? DB::table('security_audit_events')->latest('created_at')->limit(100)->get(['id', 'event', 'method', 'route', 'created_at'])->map(fn (object $row): array => [
                    'id' => (string) $row->id,
                    'event' => (string) $row->event,
                    'method' => (string) $row->method,
                    'route' => (string) $row->route,
                    'created_at' => (string) $row->created_at,
                ])
                : collect();

            return Inertia::render('admin/audit', ['events' => $events]);
        })->name('admin.audit');

        if (config('nexvary.edition') === 'website') {
            Route::middleware('can:manage-redirects')->prefix('redirects')->name('admin.redirects.')->group(function (): void {
                Route::get('/', [ShortLinkController::class, 'index'])->name('index');
                Route::post('/', [ShortLinkController::class, 'store'])->name('store');
                Route::put('/{link}', [ShortLinkController::class, 'update'])->whereNumber('link')->name('update');
                Route::patch('/{link}/status', [ShortLinkController::class, 'status'])->whereNumber('link')->name('status');
                Route::delete('/{link}', [ShortLinkController::class, 'destroy'])->whereNumber('link')->name('destroy');
            });

            Route::get('/content', function () {
                $blocks = Schema::hasTable('content_blocks')
                    ? DB::table('content_blocks')->where('key', 'not like', ResearchPublication::PREFIX.'%')->where('key', 'not like', ShortLink::PREFIX.'%')->orderBy('key')->orderBy('locale')->get(['key', 'locale', 'title', 'body', 'is_published'])
                    : collect();

                return Inertia::render('admin/content', ['blocks' => $blocks, 'researchUrl' => ResearchPublication::corporate() ? route('admin.research') : null]);
            })->name('admin.content');

            Route::post('/content', function (Request $request): RedirectResponse {
                $validated = $request->validate([
                    'key' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9._-]+$/'],
                    'locale' => ['required', 'string', Rule::in(config('nexvary.languages', ['en']))],
                    'title' => ['nullable', 'string', 'max:255'],
                    'body' => ['nullable', 'string', 'max:20000'],
                    'is_published' => ['required', 'boolean'],
                ]);

                abort_if(str_starts_with(strtolower($validated['key']), ResearchPublication::PREFIX)
                    || str_starts_with(strtolower($validated['key']), ShortLink::PREFIX), 422);

                DB::table('content_blocks')->updateOrInsert(
                    ['key' => $validated['key'], 'locale' => $validated['locale']],
                    ['title' => $validated['title'] ?? null, 'body' => $validated['body'] ?? null, 'is_published' => $validated['is_published'], 'updated_at' => now(), 'created_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')],
                );

                return back();
            })->name('admin.content.save');
        }

        Route::get('/languages', function () {
            $labels = collect(PublicLocales::labels());
            if (config('nexvary.edition') === 'mail-center') {
                $labels = $labels->only(['en', 'ar']);
            }

            $languages = $labels->map(function (string $label, string $locale): array {
                $coverage = PublicLocales::coverage($locale);

                return ['locale' => $locale, 'label' => $label, 'is_rtl' => $locale === 'ar',
                    'is_enabled' => in_array($locale, PublicLocales::available(), true),
                    'completion_percent' => $coverage, 'is_ready' => $coverage === 100,
                    'is_required' => in_array($locale, ['en', 'ar'], true)];
            })->values();

            return Inertia::render('admin/languages', ['languages' => $languages]);
        })->name('admin.languages');

        if (config('nexvary.edition') === 'website') {
            Route::post('/languages/{locale}', function (Request $request, string $locale): RedirectResponse {
                abort_unless(array_key_exists($locale, PublicLocales::labels()), 404);
                $validated = $request->validate(['is_enabled' => ['required', 'boolean']]);
                if (in_array($locale, ['en', 'ar'], true) || ($validated['is_enabled'] && PublicLocales::coverage($locale) !== 100)) {
                    throw ValidationException::withMessages(['is_enabled' => app()->getLocale() === 'ar' ? 'لا يمكن تغيير لغة أساسية أو تفعيل ترجمة غير مكتملة.' : 'Core languages cannot be disabled; incomplete translations cannot be enabled.']);
                }
                DB::table('language_settings')->updateOrInsert(['locale' => $locale], ['label' => PublicLocales::labels()[$locale], 'is_rtl' => false, 'is_enabled' => $validated['is_enabled'], 'completion_percent' => PublicLocales::coverage($locale), 'updated_at' => now()]);

                return back();
            })->name('admin.languages.update');
        }

        Route::get('/users', function (Request $request) {
            $users = DB::table('users')->orderBy('id')->get(['id', 'name', 'email', 'role', 'is_admin', 'email_verified_at', 'two_factor_confirmed_at', 'created_at'])->map(fn (object $user): array => [
                'id' => (int) $user->id,
                'name' => (string) $user->name,
                'email' => (string) $user->email,
                'role' => (string) $user->role,
                'is_admin' => (bool) $user->is_admin,
                'email_verified' => $user->email_verified_at !== null,
                'mfa_enabled' => $user->two_factor_confirmed_at !== null,
                'created_at' => (string) $user->created_at,
            ]);

            return Inertia::render('admin/users', [
                'users' => $users,
                'currentUserId' => (int) $request->user()->id,
                'changePasswordUrl' => route('admin.users.password.update', absolute: false),
                'passwordChanged' => $request->session()->get('password_changed', false),
            ]);
        })->name('admin.users');

        Route::put('/users/password', ChangeOwnPasswordController::class)
            ->middleware('throttle:5,1,change-own-password')
            ->name('admin.users.password.update');

        Route::post('/users/{user}/role', function (Request $request, int $user): RedirectResponse {
            abort_unless($request->user()?->role === 'owner', 403);
            $validated = $request->validate(['role' => ['required', Rule::in(['viewer', 'editor', 'security', 'admin', 'owner'])]]);
            $target = DB::table('users')->where('id', $user)->first(['id', 'role']);
            abort_if($target === null, 404);
            abort_if((int) $target->id === (int) $request->user()->id && $target->role === 'owner' && $validated['role'] !== 'owner', 422, 'The active owner cannot demote their own account.');
            if ($target->role === 'owner' && $validated['role'] !== 'owner') {
                abort_if(DB::table('users')->where('role', 'owner')->count() <= 1, 422, 'At least one owner is required.');
            }
            $isAdmin = in_array($validated['role'], ['security', 'admin', 'owner'], true);
            DB::table('users')->where('id', $user)->update(['role' => $validated['role'], 'is_admin' => $isAdmin, 'updated_at' => now()]);

            return back();
        })->name('admin.users.role');

        Route::get('/sessions', function (Request $request) {
            $sessionId = $request->session()->getId();
            $sessions = DB::table('sessions')->where('user_id', $request->user()->id)->orderByDesc('last_activity')->get(['id', 'ip_address', 'user_agent', 'last_activity'])->map(fn (object $session): array => [
                'id' => (string) $session->id,
                'ip_address' => $session->ip_address ? (string) $session->ip_address : null,
                'user_agent' => $session->user_agent ? (string) $session->user_agent : null,
                'last_activity' => date(DATE_ATOM, (int) $session->last_activity),
                'current' => hash_equals($sessionId, (string) $session->id),
            ]);

            return Inertia::render('admin/sessions', ['sessions' => $sessions]);
        })->name('admin.sessions');

        Route::delete('/sessions/{session}', function (Request $request, string $session): RedirectResponse {
            abort_if(hash_equals($request->session()->getId(), $session), 422, 'The current session cannot be revoked here.');
            DB::table('sessions')->where('id', $session)->where('user_id', $request->user()->id)->delete();

            return back();
        })->name('admin.sessions.destroy');

        Route::delete('/sessions', function (Request $request): RedirectResponse {
            DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();

            return back();
        })->name('admin.sessions.destroy-others');

        Route::get('/security', function (Request $request) {
            $passkeys = Schema::hasTable('passkeys')
                ? DB::table('passkeys')->where('user_id', $request->user()->id)->latest('created_at')->get(['id', 'name', 'last_used_at', 'created_at'])
                : collect();

            return Inertia::render('admin/security', [
                'mfaEnabled' => filled($request->user()->two_factor_secret),
                'mfaConfirmed' => filled($request->user()->two_factor_confirmed_at),
                'passkeys' => $passkeys,
                'authPrefix' => trim((string) config('fortify.prefix'), '/'),
            ]);
        })->name('admin.security');

        Route::get('/safescan', function () {
            $settings = DB::table('safescan_settings')->first(['max_file_mb', 'reputation_lookup_enabled', 'store_raw_files', 'privacy_mode']);

            return Inertia::render('admin/safescan', ['settings' => $settings]);
        })->name('admin.safescan');

        Route::post('/safescan', function (Request $request): RedirectResponse {
            $validated = $request->validate(['max_file_mb' => ['required', 'integer', 'between:1,512'], 'reputation_lookup_enabled' => ['required', 'boolean']]);
            DB::table('safescan_settings')->updateOrInsert(['id' => 1], ['max_file_mb' => $validated['max_file_mb'], 'reputation_lookup_enabled' => $validated['reputation_lookup_enabled'], 'store_raw_files' => false, 'privacy_mode' => 'zero-storage', 'updated_at' => now(), 'created_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);

            return back();
        })->name('admin.safescan.update');

        if (config('nexvary.edition') === 'mail-center') {
            Route::get('/settings', ServerStatusController::class)->middleware('can:manage-mail-center')->name('admin.settings');
        }

        if (config('nexvary.edition') === 'website') {
            Route::get('/updates', function (Request $request, ReleaseUpdater $updater) {
                return Inertia::render('admin/updates', [
                    'status' => $updater->status(),
                    'checked' => $request->session()->get('update.checked'),
                    'result' => $request->session()->get('update.result'),
                    'error' => $request->session()->get('update.error'),
                ]);
            })->name('admin.updates');

            Route::post('/updates/check', function (Request $request, ReleaseUpdater $updater): RedirectResponse {
                abort_unless($request->user()?->role === 'owner', 403);

                try {
                    return back()->with('update.checked', $updater->check());
                } catch (Throwable $exception) {
                    report($exception);

                    return back()->with('update.error', 'Unable to verify the update source. Check the configured release channel and try again.');
                }
            })->name('admin.updates.check');

            Route::post('/updates/install', function (Request $request, ReleaseUpdater $updater): RedirectResponse {
                abort_unless($request->user()?->role === 'owner', 403);

                try {
                    $manifest = $updater->check();
                    $result = $updater->install($manifest);

                    return back()->with('update.result', $result);
                } catch (ConnectionException $exception) {
                    report($exception);

                    return back()->with('update.error', app()->getLocale() === 'ar'
                        ? 'تعذر إكمال تنزيل حزمة التحديث. لم يبدأ التثبيت ولم تتغير ملفات الموقع. أعد المحاولة بعد التحقق من الاتصال.'
                        : 'The update package could not be fully downloaded. Installation did not start and site files were not changed. Check the connection before trying again.');
                } catch (Throwable $exception) {
                    report($exception);

                    return back()->with('update.error', 'Update did not complete. Inspect the site and protected recovery log before retrying; maintenance may remain enabled.');
                }
            })->middleware('password.confirm')->name('admin.updates.install');

            Route::post('/updates/rollback', function (ReleaseUpdater $updater): RedirectResponse {
                abort_unless(request()->user()?->role === 'owner', 403);
                try {
                    return back()->with('update.result', $updater->rollback());
                } catch (Throwable $exception) {
                    report($exception);

                    return back()->with('update.error', 'Recovery did not complete. Check maintenance and the protected backup before retrying.');
                }
            })->middleware('password.confirm')->name('admin.updates.rollback');

            Route::get('/settings', function () {
                $settings = DB::table('site_settings')->pluck('value', 'key');

                return Inertia::render('admin/settings', ['settings' => $settings]);
            })->name('admin.settings');

            Route::post('/settings', function (Request $request): RedirectResponse {
                abort_unless(in_array($request->user()?->role, ['admin', 'owner'], true), 403);
                $validated = $request->validate([
                    'website_url' => ['required', 'url:https', 'max:255'],
                    'contact_email' => ['required', 'email', 'max:255'],
                    'facebook' => ['required', 'url:https', 'max:255'],
                    'youtube' => ['required', 'url:https', 'max:255'],
                    'x' => ['required', 'url:https', 'max:255'],
                    'seo_title' => ['required', 'string', 'max:70'],
                    'seo_description' => ['required', 'string', 'max:180'],
                    'index_public_pages' => ['required', 'boolean'],
                ]);
                $pairs = [
                    'site.url' => $validated['website_url'],
                    'contact.email' => $validated['contact_email'],
                    'social.facebook' => $validated['facebook'],
                    'social.youtube' => $validated['youtube'],
                    'social.x' => $validated['x'],
                    'seo.default_title' => $validated['seo_title'],
                    'seo.default_description' => $validated['seo_description'],
                    'seo.index_public_pages' => $validated['index_public_pages'] ? '1' : '0',
                ];
                foreach ($pairs as $key => $value) {
                    DB::table('site_settings')->updateOrInsert(['key' => $key], ['value' => $value, 'is_secret' => false, 'updated_at' => now(), 'created_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
                }

                return back();
            })->name('admin.settings.update');
        }
    });

if (config('nexvary.edition') === 'website') {
    Route::get('/{redirectSlug}', [ShortLinkController::class, 'resolve'])
        ->where('redirectSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->middleware('throttle:short-links')
        ->name('redirect.short-link')
        ->fallback();
}
