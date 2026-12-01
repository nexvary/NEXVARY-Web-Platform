<?php

declare(strict_types=1);

use App\Http\Controllers\MailCenter\ConfidentialIdentityController;
use App\Http\Controllers\MailCenter\ConfidentialReadController;
use Illuminate\Support\Facades\Route;

Route::get('/confidential/read', ConfidentialReadController::class)
    ->middleware('throttle:30,1,confidential-reader-')->name('mail-center.confidential.read');
Route::post('/confidential/read', ConfidentialReadController::class)
    ->middleware('throttle:12,1,confidential-redeem-')->name('mail-center.confidential.open');
Route::post('/confidential/attachment', [ConfidentialReadController::class, 'download'])
    ->middleware('throttle:30,1,confidential-attachment-')->name('mail-center.confidential.attachment');

Route::post('/confidential/identity', [ConfidentialIdentityController::class, 'start'])
    ->block(30)->middleware('throttle:6,1,confidential-identity-')->name('mail-center.confidential.identity.start');
Route::get('/confidential/identity/callback', [ConfidentialIdentityController::class, 'finish'])
    ->block(30)->middleware('throttle:12,1,confidential-callback-')->name('mail-center.confidential.identity.finish');
