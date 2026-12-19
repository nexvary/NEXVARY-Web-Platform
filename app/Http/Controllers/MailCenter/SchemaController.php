<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Database\MailSchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

final class SchemaController
{
    public function index(Request $request): Response|RedirectResponse
    {
        if (MailSchema::ready()) {
            return to_route('admin.mail-center.index');
        }

        return Inertia::render('admin/mail-center/setup', [
            'setupUrl' => route('admin.mail-center.setup.activate', absolute: false),
            'failed' => $request->session()->get('mail.schema.failed', false),
        ]);
    }

    public function activate(): RedirectResponse
    {
        if (MailSchema::ready()) {
            return to_route('admin.mail-center.index', status: 303);
        }

        try {
            $exitCode = Artisan::call('migrate', [
                '--path' => [MailSchema::MIGRATIONS],
                '--isolated' => true,
                '--force' => true,
            ]);
            if ($exitCode === 0 && MailSchema::ready()) {
                return to_route('admin.mail-center.index', status: 303);
            }
        } catch (Throwable $failure) {
            report($failure);
        }

        return to_route('admin.mail-center.setup.index', status: 303)->with('mail.schema.failed', true);
    }
}
