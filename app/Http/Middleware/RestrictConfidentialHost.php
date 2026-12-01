<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\MailCenter\Confidential\ConfidentialDomains;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RestrictConfidentialHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('nexvary.edition') === 'mail-center' && in_array($request->getHost(), ConfidentialDomains::allowedHosts(), true)) {
            abort_unless(in_array($request->getPathInfo(), ['/confidential/read', '/confidential/attachment'], true), 404);
        }

        return $next($request);
    }
}
