<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\StandaloneModules;
use App\Support\SecurityAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class ModuleController
{
    public function index(): Response
    {
        abort_unless(config('nexvary.edition') === 'mail-center', 404);

        return Inertia::render('admin/mail-center/modules', [
            'modules' => StandaloneModules::states(),
            'updateUrl' => route('admin.mail-center.modules.update', absolute: false),
            'draftsUrl' => route('admin.mail-center.index', absolute: false),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(config('nexvary.edition') === 'mail-center', 404);
        $data = $request->validate([
            'module' => ['required', 'string', 'in:'.implode(',', StandaloneModules::NAMES)],
            'enabled' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $data): void {
            $enabled = $request->boolean('enabled');
            StandaloneModules::set($data['module'], $enabled);
            SecurityAudit::record($request, 'mail.module.updated', ['module' => $data['module'], 'enabled' => $enabled]);
        }, 3);

        return to_route('admin.mail-center.modules.index', status: 303);
    }
}
