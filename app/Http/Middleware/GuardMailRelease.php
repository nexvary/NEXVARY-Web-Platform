<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class GuardMailRelease
{
    public function handle(Request $request, Closure $next): Response
    {
        $root = config('mail-center.release_root');
        if (config('nexvary.edition') !== 'mail-center' || ! $root) {
            return $next($request);
        }

        $lock = @fopen($root.'/control/runtime.lock', 'rb');
        if (! $lock) {
            return response()->json(['status' => 'maintenance'], 503, ['Retry-After' => '5']);
        }

        try {
            clearstatcache(true);
            if (! flock($lock, LOCK_SH | LOCK_NB) || file_exists($root.'/control/transaction.json')
                || realpath($root.'/current') !== realpath(base_path())) {
                return response()->json(['status' => 'maintenance'], 503, ['Retry-After' => '5']);
            }

            return $next($request);
        } finally {
            fclose($lock);
        }
    }
}
