<?php

use App\Http\Middleware\AuditAdminActivity;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureAppCenter;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\UseCspNonce;
use App\Http\Middleware\WhiteLabelSurface;
use App\Http\Middleware\WhiteLabelTraffic;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: [
            __DIR__.'/../routes/web.php',
            __DIR__.'/../routes/app-public.php',
            __DIR__.'/../routes/our-work.php',
            __DIR__.'/../routes/contact.php',
            __DIR__.'/../routes/app-center.php',
            __DIR__.'/../routes/public-seo.php',
            __DIR__.'/../routes/security-command.php',
            __DIR__.'/../routes/deployments.php',
            __DIR__.'/../routes/white-label.php',
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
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
            WhiteLabelTraffic::class,
            WhiteLabelSurface::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'token', 'api_key', 'code']);
    })->create();
