<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'mode' => 'personal']))
    ->middleware('throttle:public-health')->name('health.public');
