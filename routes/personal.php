<?php

declare(strict_types=1);

use App\Http\Controllers\ChangeOwnPasswordController;
use App\Http\Controllers\PersonalAdminController as Panel;
use App\Http\Controllers\PersonalController as Site;
use App\Http\Controllers\PersonalMediaController;
use App\Http\Controllers\PersonalSecurityController as Security;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'mode' => 'personal']))
    ->middleware('throttle:public-health')->name('health.public');

Route::get('/robots.txt', [Site::class, 'robots']);
Route::get('/sitemap.xml', [Site::class, 'sitemap']);
Route::post('/contact', [Site::class, 'contact'])->middleware('throttle:5,1');
Route::get('/media/{hash}', [Panel::class, 'file'])->where('hash', '[a-f0-9]{64}');
Route::get('/publications/{slug}/{format}', [Site::class, 'export'])->whereIn('format', ['bib', 'ris']);
Route::middleware(['auth', 'verified', 'admin', 'throttle:admin', 'audit.admin', 'can:personal-owner'])->group(function () {
    Route::get('/portfolio/{slug?}', [Site::class, 'portfolio']);
    Route::prefix(config('nexvary.admin_prefix'))->group(function () {
        Route::post('/security', [Security::class, 'security'])->middleware('throttle:6,1');
        Route::post('/accounts', [Security::class, 'account'])->middleware('throttle:5,1');
        Route::get('/users', [Panel::class, 'index'])->name('admin.users');
        Route::put('/users/password', ChangeOwnPasswordController::class)->middleware('throttle:5,1');
        Route::post('/batch', [Panel::class, 'batch']);
        Route::post('/save', [Panel::class, 'save']);
        Route::post('/restore/{id}', [Panel::class, 'restore']);
        Route::post('/media/{hash}', [PersonalMediaController::class, 'update'])->where('hash', '[a-f0-9]{64}');
        Route::post('/upload', [Panel::class, 'upload']);
        Route::post('/reply/{id}', [Panel::class, 'reply']);
        Route::post('/repository', [Panel::class, 'repository'])->middleware('throttle:6,1');
        Route::post('/import', [Panel::class, 'lookup'])->middleware('throttle:6,1');
    });
});
Route::get('/', [Site::class, 'page'])->name('personal.home');
Route::get('/{section}/{slug?}', [Site::class, 'page'])
    ->whereIn('section', ['about', 'research', 'projects', 'publications', 'achievements', 'verify', 'search', 'contact', 'profiles', 'news', 'memberships']);

Route::middleware(['auth', 'verified', 'admin', 'throttle:admin', 'audit.admin'])->prefix(config('nexvary.admin_prefix'))->group(function () {
    Route::get('/', function (Request $request) {
        if ($request->user()->can('personal-owner')) {
            return app(Panel::class)->index($request);
        }

        return app(Security::class)->contribute($request);
    })->name('admin.dashboard');
    Route::post('/submit', [Security::class, 'contribute']);
});

Route::post('/'.config('nexvary.admin_prefix').'/preview', [Panel::class, 'preview'])
    ->middleware(['auth', 'verified', 'admin', 'can:personal-owner', 'throttle:45,1', 'audit.admin']);

require __DIR__.'/backups.php';
