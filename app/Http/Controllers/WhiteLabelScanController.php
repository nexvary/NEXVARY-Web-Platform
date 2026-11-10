<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WhiteLabel\DependencyAdvisories;
use App\Services\WhiteLabel\ProviderUnavailable;
use App\Services\WhiteLabel\SiteOwnership;
use App\Services\WhiteLabel\SiteScanQueue;
use App\Support\Brand;
use App\Support\SecurityAudit;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class WhiteLabelScanController
{
    public function index(Request $request, SiteOwnership $ownership)
    {
        return view('white-label.scans', [
            'brand' => Brand::profile(), 'locale' => $request->query('lang') === 'ar' ? 'ar' : 'en', 'verified' => $ownership->verified(),
            'scans' => DB::table('white_label_site_scans')->latest('id')->limit(10)->get()->map(function (object $scan): object {
                $scan->results = json_decode($scan->results, true, flags: JSON_THROW_ON_ERROR);
                $scan->total = count(json_decode($scan->paths, true, flags: JSON_THROW_ON_ERROR));

                return $scan;
            }),
        ]);
    }

    public function dependencies(Request $request, DependencyAdvisories $advisories)
    {
        $request->validate(['authorized' => ['accepted']]);
        try {
            $advisories->run();
        } catch (ProviderUnavailable $error) {
            return back()->withErrors(['scan' => $error->getMessage()]);
        } catch (ConnectionException) {
            return back()->withErrors(['scan' => 'OSV could not be reached. No clean result was recorded.']);
        }

        return back()->with('status', 'Dependency advisory snapshot saved / تم حفظ نتيجة مراجعة الاعتماديات');
    }

    public function verify(Request $request, SiteOwnership $ownership)
    {
        try {
            $ownership->verify();
        } catch (ProviderUnavailable $error) {
            return back()->withErrors(['scan' => $error->getMessage()]);
        } catch (ConnectionException) {
            return back()->withErrors(['scan' => 'Ownership verification network request failed.']);
        }
        SecurityAudit::record($request, 'scan.ownership_verified');

        return back()->with('status', 'Ownership verified for 30 days / تم إثبات ملكية النطاق لمدة 30 يومًا');
    }

    public function store(Request $request, SiteScanQueue $queue)
    {
        $validated = $request->validate(['authorized' => ['accepted'], 'probes' => ['required', 'boolean']]);
        try {
            $id = $queue->enqueue((bool) $validated['probes']);
        } catch (ProviderUnavailable $error) {
            return back()->withErrors(['scan' => $error->getMessage()]);
        }
        SecurityAudit::record($request, 'scan.queued', ['scan_id' => $id, 'probes_authorized' => (bool) $validated['probes']]);

        return back()->with('status', 'Scan queued for cron processing / تمت إضافة الفحص إلى قائمة الصيانة المجدولة');
    }
}
