<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'edition' => config('nexvary.edition'),
            'canManageMailCenter' => $request->user()?->can('manage-mail-center') ?? false,
            'canManageRedirects' => $request->user()?->can('manage-redirects') ?? false,
            'locale' => app()->getLocale(),
            'adminPrefix' => '/'.trim((string) config('nexvary.admin_prefix'), '/'),
        ]);
    }
}
