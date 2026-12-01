<?php

use App\Http\Middleware\AuditAdminActivity;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureAppCenter;
use App\Http\Middleware\GuardMailRelease;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RestrictConfidentialHost;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\UseCspNonce;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/edition.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trimStrings(except: ['mail_body', 'mail_signature', 'smtp_password', 'imap_password', 'mail_contact_notes', 'mail_search_sender', 'mail_search_subject', 'mail_search_preview', 'mail_provider_token', 'access_token', 'confidential_password', 'reader_grant', 'confidential_code', 'confidential_recipient', 'notice_recipient', 'sender_alias']);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'app.center' => EnsureAppCenter::class,
            'audit.admin' => AuditAdminActivity::class,
        ]);

        $middleware->append(RestrictConfidentialHost::class);

        $middleware->web(prepend: [GuardMailRelease::class]);

        $middleware->web(append: [
            SetLocale::class,
            UseCspNonce::class,
            SecurityHeaders::class,
            HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['mail_contact_email', 'mail_recipients', 'mail_cc', 'mail_bcc', 'mail_subject', 'mail_body', 'mail_signature', 'smtp_password', 'imap_password', 'mail_contact_notes', 'mail_search_sender', 'mail_search_subject', 'mail_search_preview', 'mail_folder_name', 'mail_provider_token', 'access_token', 'confidential_password', 'reader_grant', 'confidential_code', 'confidential_recipient', 'notice_recipient', 'sender_alias']);
    })->create();
