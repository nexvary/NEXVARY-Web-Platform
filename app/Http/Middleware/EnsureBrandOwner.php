<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Brand;
use Closure;
use Illuminate\Http\Request;

final class EnsureBrandOwner
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(Brand::enabled() && $request->user()?->role === 'owner', 403);

        return $next($request);
    }
}
