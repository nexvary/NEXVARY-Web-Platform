<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Brand;
use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'locale' => app()->getLocale(),
            'adminPrefix' => '/'.trim((string) config('nexvary.admin_prefix'), '/'),
            'brand' => Brand::profile(),
            'canManageBrand' => Brand::enabled() && $request->user()?->role === 'owner',
        ]);
    }
}
