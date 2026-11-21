<?php

declare(strict_types=1);

use App\Http\Controllers\BrandingController;
use App\Http\Controllers\WhiteLabelIntegrationsController;
use App\Http\Controllers\WhiteLabelLicenseController;
use App\Http\Controllers\WhiteLabelMonitoringController;
use App\Http\Controllers\WhiteLabelScanController;
use App\Http\Controllers\WhiteLabelSchemaController;
use App\Http\Controllers\WhiteLabelSecurityController;
use App\Http\Controllers\WhiteLabelSeoController;
use App\Http\Controllers\WhiteLabelSystemController;
use App\Http\Controllers\WhiteLabelUpdatesController;
use App\Http\Middleware\EnsureBrandOwner;
use App\Http\Middleware\EnsureIndependentBrand;
use App\Services\WhiteLabel\SiteOwnership;
use App\Support\SiteTools;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// The independent public surface answers this route only after a challenge is created.
Route::get(SiteOwnership::PATH, function () {
    abort_unless(SiteTools::ready(), 404);
    $token = DB::table('site_settings')->where('key', 'white_label.ownership_token')->value('value');
    abort_unless(is_string($token) && $token !== '', 404);

    return response($token, 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
});
Route::get('/brand-assets/{file}', [BrandingController::class, 'asset'])->where('file', '[A-Za-z0-9.]+');
Route::prefix(config('nexvary.admin_prefix'))->middleware(['auth', 'verified', 'admin', 'throttle:admin', 'audit.admin', EnsureBrandOwner::class])->group(function (): void {
    Route::get('/structured-data', [WhiteLabelSchemaController::class, 'index'])->name('admin.white-label.schema');
    Route::post('/structured-data', [WhiteLabelSchemaController::class, 'save'])->name('admin.white-label.schema.save');
    Route::get('/system-health', [WhiteLabelSystemController::class, 'index'])->name('admin.white-label.system');
    Route::post('/site-assessment/dependencies', [WhiteLabelScanController::class, 'dependencies'])->middleware('throttle:2,1')->name('admin.white-label.scans.dependencies');
    Route::get('/site-assessment', [WhiteLabelScanController::class, 'index'])->name('admin.white-label.scans');
    Route::post('/site-assessment/verify', [WhiteLabelScanController::class, 'verify'])->middleware('throttle:2,1')->name('admin.white-label.scans.verify');
    Route::post('/site-assessment', [WhiteLabelScanController::class, 'store'])->middleware('throttle:2,1')->name('admin.white-label.scans.store');
    Route::get('/integrations', [WhiteLabelIntegrationsController::class, 'index'])->name('admin.white-label.integrations');
    Route::get('/integrations/snapshots/{id}', [WhiteLabelIntegrationsController::class, 'export'])->whereNumber('id')->name('admin.white-label.integrations.export');
    Route::post('/integrations', [WhiteLabelIntegrationsController::class, 'save'])->name('admin.white-label.integrations.save');
    Route::post('/integrations/sync', [WhiteLabelIntegrationsController::class, 'sync'])->middleware('throttle:2,1')->name('admin.white-label.integrations.sync');
    Route::post('/integrations/properties', [WhiteLabelIntegrationsController::class, 'properties'])->middleware('throttle:5,1')->name('admin.white-label.integrations.properties');
    Route::post('/integrations/{provider}/disconnect', [WhiteLabelIntegrationsController::class, 'disconnect'])->name('admin.white-label.integrations.disconnect');
    Route::get('/integrations/google/start', [WhiteLabelIntegrationsController::class, 'start'])->middleware('throttle:5,1')->name('admin.white-label.google.start');
    Route::get('/integrations/google/callback', [WhiteLabelIntegrationsController::class, 'callback'])->name('admin.white-label.google.callback');
    Route::get('/visitor-analytics', [WhiteLabelMonitoringController::class, 'index'])->name('admin.white-label.monitoring');
    Route::post('/visitor-analytics/settings', [WhiteLabelMonitoringController::class, 'settings'])->name('admin.white-label.monitoring.settings');
    Route::post('/visitor-analytics/policies', [WhiteLabelMonitoringController::class, 'policy'])->name('admin.white-label.policy');
    Route::post('/visitor-analytics/policies/{id}/revoke', [WhiteLabelMonitoringController::class, 'revoke'])->whereNumber('id')->name('admin.white-label.policy.revoke');
    Route::post('/visitor-analytics/deliveries/{id}/retry', [WhiteLabelMonitoringController::class, 'retry'])->whereNumber('id')->name('admin.white-label.delivery.retry');
    Route::post('/visitor-analytics/alerts/{id}/acknowledge', [WhiteLabelMonitoringController::class, 'acknowledge'])->whereNumber('id')->name('admin.white-label.alert.acknowledge');
    Route::get('/security-center', [WhiteLabelSecurityController::class, 'index'])->name('admin.white-label.security');
    Route::get('/seo-intelligence', [WhiteLabelSeoController::class, 'index'])->name('admin.white-label.seo');
    Route::post('/seo-intelligence', [WhiteLabelSeoController::class, 'store'])->middleware('throttle:2,1')->name('admin.white-label.seo.run');
    Route::get('/branding', [BrandingController::class, 'edit'])->middleware(EnsureIndependentBrand::class)->name('admin.branding');
    Route::post('/branding', [BrandingController::class, 'update'])->middleware(EnsureIndependentBrand::class)->name('admin.branding.save');
    Route::post('/branding/page', [BrandingController::class, 'page'])->middleware(EnsureIndependentBrand::class)->name('admin.branding.page');
    // SiteOS commercial: license and updates (independent brand only — EnsureIndependentBrand
    // guards at the router level; controllers also abort_unless(Brand::enabled(), 404)).
    Route::middleware(EnsureIndependentBrand::class)->group(function (): void {
        Route::get('/license', [WhiteLabelLicenseController::class, 'index'])->name('admin.white-label.license');
        Route::get('/siteos-updates', [WhiteLabelUpdatesController::class, 'index'])->name('admin.white-label.updates');
        Route::post('/siteos-updates/check', [WhiteLabelUpdatesController::class, 'check'])->name('admin.white-label.updates.check');
        Route::post('/siteos-updates/install', [WhiteLabelUpdatesController::class, 'install'])->middleware('password.confirm')->name('admin.white-label.updates.install');
        Route::post('/siteos-updates/rollback', [WhiteLabelUpdatesController::class, 'rollback'])->middleware('password.confirm')->name('admin.white-label.updates.rollback');
    });
});

// Explicit fallback keeps unknown GET requests observable without recording their raw paths.
Route::fallback(fn () => abort(404))->name('platform.unmatched');
