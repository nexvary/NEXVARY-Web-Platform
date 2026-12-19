<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PersonalOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('nexvary.personal') && app()->isProduction()) {
            $origin = rtrim((string) config('app.url'), '/');
            if (! $request->isSecure() || $request->getSchemeAndHttpHost() !== $origin) {
                return response(config('personal-errors.421')[(int) ($request->query('lang') === 'ar')], 421, ['Cache-Control' => 'no-store']);
            }
        }

        return $next($request);
    }
}
