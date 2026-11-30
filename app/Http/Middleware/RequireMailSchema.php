<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\MailCenter\Database\MailSchema;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireMailSchema
{
    public function handle(Request $request, Closure $next): Response
    {
        return MailSchema::ready() ? $next($request) : to_route('admin.mail-center.setup.index', status: 303);
    }
}
