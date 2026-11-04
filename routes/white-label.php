<?php

declare(strict_types=1);

use App\Http\Controllers\BrandingController;
use App\Http\Middleware\EnsureBrandOwner;
use Illuminate\Support\Facades\Route;

Route::get('/brand-assets/{file}', [BrandingController::class, 'asset'])->where('file', '[A-Za-z0-9.]+');
Route::prefix(config('nexvary.admin_prefix'))->middleware(['auth', 'verified', 'admin', 'throttle:admin', 'audit.admin', EnsureBrandOwner::class])->group(function (): void {
    Route::get('/branding', [BrandingController::class, 'edit'])->name('admin.branding');
    Route::post('/branding', [BrandingController::class, 'update'])->name('admin.branding.save');
    Route::post('/branding/page', [BrandingController::class, 'page'])->name('admin.branding.page');
});
