<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class DevelopmentShowcase
{
    public static function projects(): Collection
    {
        $ar = app()->getLocale() === 'ar';

        $projects = collect(config('project-showcase', []));

        if ($projects->has('nexvary-foodguard') && Schema::hasTable('portfolio_apps')
            && DB::table('portfolio_apps')
                ->where('slug', 'nexvary-foodguard')
                ->where('visibility', 'public')
                ->where('is_published', true)
                ->where('distribution_mode', 'showcase')
                ->where('download_enabled', false)
                ->exists()) {
            $projects->forget('nexvary-foodguard');
        }

        return $projects->map(function (array $project, string $slug) use ($ar): object {
            [$category, $summary] = $project[$ar ? 'ar' : 'en'];

            return (object) [
                'slug' => $slug, 'name' => $project['name'], 'platform' => $project['platform'],
                'category' => __($category), 'summary' => __($summary), 'description' => null,
                'lifecycle_status' => __($ar ? 'قيد التطوير' : 'In Development'),
                'availability_note' => __($ar
                    ? 'هذا المشروع قيد العمل والتطوير. الصفحة للتعريف فقط، ولا تتوفر روابط تحميل أو إصدار تجاري معلن هنا.'
                    : 'Work on this project is ongoing. This is an introduction only; no downloads or commercial release are offered here.'),
                'distribution_mode' => 'showcase', 'download_enabled' => false,
                'can_download' => false, 'apk_url' => null, 'request_url' => null,
                'website_url' => null, 'repository_url' => null, 'icon_url' => null,
                'version' => null, 'tagline' => null, 'visibility' => null,
                'technologies' => [], 'features' => [], 'screenshots' => [],
                'updated_at' => null, 'is_development_showcase' => true,
            ];
        });
    }
}
