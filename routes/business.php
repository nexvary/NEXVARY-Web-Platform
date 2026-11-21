<?php

declare(strict_types=1);

use App\Http\Controllers\Business\Admin\BusinessDashboardController;
use App\Http\Controllers\Business\Admin\BusinessOrderAdminController;
use App\Http\Controllers\Business\Admin\BusinessServiceAdminController;
use App\Http\Controllers\Business\BusinessApplicationController;
use App\Http\Controllers\Business\BusinessLaunchController;
use App\Http\Controllers\Business\BusinessOrderController;
use Illuminate\Support\Facades\Route;

// ── Public Business Launch routes ────────────────────────────────────────────
Route::prefix('services')->name('business.')->group(function (): void {
    Route::get('/business-launch', [BusinessLaunchController::class, 'index'])->name('index');
    Route::get('/pricing', [BusinessLaunchController::class, 'pricing'])->name('pricing');
    Route::get('/company-formation', [BusinessLaunchController::class, 'companyFormation'])->name('service.company-formation');
    Route::get('/ein-assistance', [BusinessLaunchController::class, 'einAssistance'])->name('service.ein-assistance');
    Route::get('/domain-hosting', [BusinessLaunchController::class, 'domainHosting'])->name('service.domain-hosting');
    Route::get('/website-setup', [BusinessLaunchController::class, 'websiteSetup'])->name('service.website-setup');

    // Application wizard
    Route::get('/request', [BusinessApplicationController::class, 'create'])->name('apply');
    Route::post('/request', [BusinessApplicationController::class, 'store'])->name('apply.store');

    // Order status (public — authenticated by reference + email)
    Route::get('/order-status', [BusinessOrderController::class, 'lookup'])->name('order.status');
    Route::get('/order-status/{ref}/confirmation', [BusinessOrderController::class, 'confirmation'])->name('order.confirmation');
    Route::get('/order/{ref}/document/{doc}', [BusinessOrderController::class, 'downloadDocument'])->name('order.document');
});

// ── Admin Business Launch routes ─────────────────────────────────────────────
Route::prefix(config('nexvary.admin_prefix', 'secure-control'))
    ->middleware(['web', 'admin', 'auth', 'audit.admin'])
    ->name('admin.business.')
    ->group(function (): void {
        Route::get('/business', [BusinessDashboardController::class, 'index'])->name('dashboard');

        Route::prefix('business/orders')->name('orders.')->group(function (): void {
            Route::get('/', [BusinessOrderAdminController::class, 'index'])->name('index');
            Route::get('/{id}', [BusinessOrderAdminController::class, 'show'])->name('show');
            Route::patch('/{id}/status', [BusinessOrderAdminController::class, 'updateStatus'])->name('status');
            Route::post('/{id}/message', [BusinessOrderAdminController::class, 'sendMessage'])->name('message');
            Route::post('/{id}/document', [BusinessOrderAdminController::class, 'uploadDocument'])->name('document');
            Route::get('/{orderId}/document/{docId}', [BusinessOrderAdminController::class, 'downloadDocument'])->name('document.download');
            Route::patch('/{id}/notes', [BusinessOrderAdminController::class, 'saveNotes'])->name('notes');
        });

        Route::prefix('business/catalog')->name('catalog.')->group(function (): void {
            Route::get('/', [BusinessServiceAdminController::class, 'index'])->name('index');
            Route::patch('/service/{id}', [BusinessServiceAdminController::class, 'updateService'])->name('service');
            Route::patch('/bundle/{id}', [BusinessServiceAdminController::class, 'updateBundlePrice'])->name('bundle');
        });
    });
