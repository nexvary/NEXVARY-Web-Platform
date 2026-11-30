<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Domains\DomainDiagnostics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class DomainController
{
    private const DOMAIN = '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/iD';

    public function index(Request $request): Response
    {
        return Inertia::render('admin/mail-center/domains', [
            'report' => $request->session()->get('mail.domain.report'),
            'scanUrl' => route('admin.mail-center.domains.scan', absolute: false),
            'draftsUrl' => route('admin.mail-center.index', absolute: false),
        ]);
    }

    public function scan(Request $request, DomainDiagnostics $diagnostics): RedirectResponse
    {
        $data = $request->validate([
            'domain' => ['required', 'string', 'max:230', 'regex:'.self::DOMAIN],
            'selector' => ['nullable', 'string', 'max:63', 'regex:/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/iD'],
        ]);
        if (isset($data['selector']) && strlen($data['selector'].'._domainkey.'.$data['domain']) > 253) {
            throw ValidationException::withMessages(['selector' => __('validation.max.string', ['attribute' => 'selector', 'max' => 253 - strlen('._domainkey.'.$data['domain'])])]);
        }
        $result = $diagnostics->inspect((int) $request->user()->getAuthIdentifier(), strtolower($data['domain']), $data['selector'] ?? null);

        return to_route('admin.mail-center.domains.index', status: 303)->with('mail.domain.report', $result);
    }
}
