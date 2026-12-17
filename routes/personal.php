<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PersonalController as Site;
use App\Http\Controllers\PersonalAdminController as Panel;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'mode' => 'personal']))
    ->middleware('throttle:public-health')->name('health.public');

Route::get('/robots.txt', [Site::class,'robots']);
Route::get('/sitemap.xml', [Site::class,'sitemap']);
Route::post('/contact', [Site::class,'contact'])->middleware('throttle:5,1');
Route::get('/media/{hash}', [Panel::class,'file'])->where('hash','[a-f0-9]{64}');
Route::get('/publications/{slug}/{format}', [Site::class,'export'])->whereIn('format',['bib','ris']);
Route::middleware(['auth','verified','admin','throttle:admin','audit.admin','can:personal-owner'])->group(function () {
    Route::get('/portfolio/{slug?}', [Site::class,'portfolio']);
    Route::prefix(config('nexvary.admin_prefix'))->group(function () {
        Route::get('/', [Panel::class,'index'])->name('admin.dashboard');
        Route::get('/users', [Panel::class,'index'])->name('admin.users');
        Route::put('/users/password', App\Http\Controllers\ChangeOwnPasswordController::class)->middleware('throttle:5,1');
        Route::post('/save', [Panel::class,'save']);
        Route::post('/restore/{id}', [Panel::class,'restore']);
        Route::post('/upload', [Panel::class,'upload']);
        Route::post('/reply/{id}', [Panel::class,'reply']);
        Route::post('/import', [Panel::class,'lookup'])->middleware('throttle:6,1');
    });
});
Route::get('/', [Site::class,'page'])->name('personal.home');
Route::get('/{section}/{slug?}', [Site::class,'page'])
    ->whereIn('section',['about','research','projects','publications','achievements','verify','search','contact','profiles']);
