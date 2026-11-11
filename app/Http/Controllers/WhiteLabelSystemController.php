<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WhiteLabel\Contracts\LicenseProvider;
use App\Services\WhiteLabel\SystemHealth;
use App\Support\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class WhiteLabelSystemController
{
    public function index(Request $request, SystemHealth $health, LicenseProvider $license)
    {
        return view('white-label.system', [
            'brand' => Brand::profile(), 'locale' => $request->query('lang') === 'ar' ? 'ar' : 'en', 'checks' => $health->checks(),
            'version' => SystemHealth::VERSION, 'license' => $license->status(),
            'heartbeats' => DB::table('site_settings')->whereIn('key', ['white_label.maintenance_at', 'white_label.scan_worker_at', 'white_label.scheduled_worker_at'])->pluck('value', 'key'),
            'pending' => DB::table('white_label_site_scans')->whereIn('status', ['queued', 'running'])->count(),
        ]);
    }
}
