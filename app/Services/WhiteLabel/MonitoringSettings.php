<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use Illuminate\Support\Facades\DB;

final class MonitoringSettings
{
    public function read(): array
    {
        $stored = DB::table('site_settings')->where('key', 'white_label.monitoring')->value('value');

        return array_replace(['analytics' => false, 'detection' => false, 'request_limit' => 120, 'alert_email' => '', 'scheduled_seo' => false, 'scheduled_network' => false, 'scheduled_providers' => false, 'scheduled_dependencies' => false], $stored ? json_decode($stored, true, flags: JSON_THROW_ON_ERROR) : []);
    }

    public function save(array $settings): void
    {
        DB::table('site_settings')->updateOrInsert(['key' => 'white_label.monitoring'], [
            'value' => json_encode($settings, JSON_THROW_ON_ERROR), 'is_secret' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
