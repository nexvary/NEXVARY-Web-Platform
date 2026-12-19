<?php

use App\Http\Middleware\AuditAdminActivity;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureAppCenter;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PersonalOrigin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\UseCspNonce;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/platform.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(PersonalOrigin::class);
        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'app.center' => EnsureAppCenter::class,
            'audit.admin' => AuditAdminActivity::class,
        ]);

        $middleware->web(append: [
            SetLocale::class,
            UseCspNonce::class,
            SecurityHeaders::class,
            HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function ($response) {
            $status = $response->getStatusCode();
            if (! config('nexvary.personal') || ! config("personal-errors.$status") || request()->expectsJson() || request()->header('X-Inertia') || request()->isMethod('HEAD')) {
                return $response;
            }
            $choice = request()->query('lang');
            $locale = in_array($choice, ['ar', 'en'], true) ? $choice : app()->getLocale();
            $messageText = config("personal-errors.$status")[(int) ($locale === 'ar')];
            $response->setContent(view('personal.error', compact('locale', 'messageText', 'status'))->render());
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            $response->headers->set('Content-Security-Policy', "default-src 'self'; frame-ancestors 'none'; object-src 'none'; base-uri 'none'");

            return $response;
        });
    })->create();
