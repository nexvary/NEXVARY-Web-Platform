<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WhiteLabel\FileIntegrity;
use App\Support\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Features;

final class WhiteLabelSecurityController
{
    public function index(Request $request, FileIntegrity $integrity)
    {
        $checks = [
            'debug_disabled' => ! config('app.debug'),
            'production_environment' => app()->environment('production'),
            'application_key_configured' => filled(config('app.key')),
            'secure_session_cookie' => (bool) config('session.secure'),
            'http_only_session_cookie' => (bool) config('session.http_only'),
            'session_encryption' => (bool) config('session.encrypt'),
            'mfa_available' => in_array(Features::twoFactorAuthentication(), config('fortify.features', []), true),
        ];

        return view('white-label.security', [
            'brand' => Brand::profile(), 'locale' => $request->query('lang') === 'ar' ? 'ar' : 'en',
            'checks' => $checks, 'integrity' => $integrity->compare(),
            // Read only explicit safe columns, never arbitrary event metadata.
            'events' => DB::table('security_audit_events')->latest('created_at')->paginate(30, ['event', 'method', 'created_at']),
        ]);
    }
}
