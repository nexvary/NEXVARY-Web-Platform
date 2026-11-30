<?php

declare(strict_types=1);

use App\Http\Controllers\MailCenter\DraftController;
use Illuminate\Support\Facades\Route;
use Inertia\EncryptHistoryMiddleware;

Route::prefix(config('nexvary.admin_prefix').'/mail-center')
    ->name('admin.mail-center.')
    ->middleware(['auth', 'verified', 'admin', 'can:manage-mail-center', 'throttle:admin', 'audit.admin', EncryptHistoryMiddleware::class])
    ->group(function (): void {
        Route::get('/', [DraftController::class, 'index'])->name('index');
        Route::post('/drafts', [DraftController::class, 'store'])->name('drafts.store');
        Route::get('/drafts/{draft}', [DraftController::class, 'edit'])->whereNumber('draft')->name('drafts.edit');
        Route::put('/drafts/{draft}', [DraftController::class, 'update'])->whereNumber('draft')->name('drafts.update');
        Route::delete('/drafts/{draft}', [DraftController::class, 'destroy'])->whereNumber('draft')->name('drafts.destroy');
    });
