<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class PublicIndexing
{
    public static function enabled(): bool
    {
        if (Brand::enabled()) {
            return Schema::hasTable('site_settings')
                && DB::table('site_settings')->where('key', 'white_label.index_public_pages')->value('value') === '1';
        }

        return ! Schema::hasTable('site_settings')
            || DB::table('site_settings')->where('key', 'seo.index_public_pages')->value('value') !== '0';
    }
}
