<?php

declare(strict_types=1);

use App\Support\BackupDashboard;
use Illuminate\Support\Facades\Route;

Route::prefix(config('nexvary.admin_prefix').'/backups')
    ->middleware(['auth', 'verified', 'admin', 'throttle:admin', 'audit.admin'])
    ->group(function () {
        Route::get('/', [BackupDashboard::class, 'index'])->name('backup.index');
        Route::get('/download', [BackupDashboard::class, 'download'])->middleware(['signed', 'password.confirm'])->name('backup.download');
        Route::post('/{action}', [BackupDashboard::class, 'operate'])->middleware('password.confirm')->name('backup.operate');
    });
