<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/** Operational tools are shared; public branding remains an independent decision. */
final class SiteTools
{
    public static function enabled(): bool
    {
        return Brand::enabled() || (bool) config('nexvary.site_tools', true);
    }

    public static function ready(): bool
    {
        return self::enabled() && (Brand::enabled() ? Schema::hasTable('white_label_scheduled_runs') : app(CorporateToolsBootstrap::class)->state() === 'ready');
    }
}
