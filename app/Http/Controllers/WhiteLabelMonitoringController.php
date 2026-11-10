<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WhiteLabel\AccessPolicy;
use App\Services\WhiteLabel\MonitoringSettings;
use App\Support\Brand;
use App\Support\SecurityAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class WhiteLabelMonitoringController
{
    public function index(Request $request, MonitoringSettings $settings)
    {
        $metrics = DB::table('white_label_request_metrics')->where('created_at', '>=', now()->subDay());
        $policies = DB::table('white_label_access_policies')->whereNull('revoked_at')->where('expires_at', '>', now())->latest('id')->limit(100)->get()
            ->map(function (object $policy): object {
                $policy->target = Crypt::decryptString($policy->target_encrypted);

                return $policy;
            });

        return view('white-label.monitoring', [
            'brand' => Brand::profile(), 'locale' => $request->query('lang') === 'ar' ? 'ar' : 'en',
            'settings' => $settings->read(), 'policies' => $policies,
            'requests' => (clone $metrics)->count(), 'visitors' => (clone $metrics)->distinct()->count('visitor_hash'),
            'blocked' => (clone $metrics)->where('blocked', true)->count(), 'bots' => (clone $metrics)->where('bot', true)->count(),
            'countries' => (clone $metrics)->selectRaw('country, COUNT(*) AS total')->groupBy('country')->orderByDesc('total')->get(),
            'pages' => (clone $metrics)->selectRaw('surface, COUNT(*) AS total')->groupBy('surface')->orderByDesc('total')->limit(20)->get(),
            'devices' => (clone $metrics)->selectRaw('device, COUNT(*) AS total')->groupBy('device')->get(),
            'statuses' => (clone $metrics)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->get(),
            'referrers' => (clone $metrics)->whereNotNull('referrer_host')->selectRaw('referrer_host, COUNT(*) AS total')->groupBy('referrer_host')->orderByDesc('total')->limit(20)->get(),
            'alerts' => DB::table('white_label_alerts')->latest('id')->limit(50)->get(),
            'signals' => DB::table('white_label_security_events')->latest('id')->limit(50)->get(['kind', 'status', 'created_at']),
            'deliveries' => DB::table('white_label_alert_deliveries')->latest('id')->limit(30)->get(['alert_id', 'status', 'error_code', 'created_at']),
        ]);
    }

    public function settings(Request $request, MonitoringSettings $settings)
    {
        $validated = $request->validate([
            'analytics' => ['required', 'boolean'], 'detection' => ['required', 'boolean'],
            'scheduled_seo' => ['required', 'boolean'], 'request_limit' => ['required', 'integer', 'min:30', 'max:600'],
            'alert_email' => ['nullable', 'email:rfc', 'max:255'],
        ]);
        $settings->save([...$validated, 'alert_email' => $validated['alert_email'] ?? '']);
        SecurityAudit::record($request, 'monitoring.settings_changed');

        return back()->with('status', 'Saved / تم الحفظ');
    }

    public function policy(Request $request, AccessPolicy $policies)
    {
        $validated = $request->validate([
            'kind' => ['required', Rule::in(['ip', 'country'])], 'action' => ['required', Rule::in(['allow', 'block', 'monitor'])],
            'target' => ['required', 'string', 'max:45'], 'hours' => ['required', 'integer', 'min:1', 'max:168'],
            'reason' => ['required', 'string', 'max:200'],
        ]);
        $target = strtoupper(trim($validated['target']));
        validator(['target' => $target], ['target' => $validated['kind'] === 'ip' ? ['required', 'ip'] : ['required', 'regex:/^[A-Z]{2}$/D', Rule::notIn(['XX', 'T1'])]])->validate();
        $id = $policies->create($validated['kind'], $validated['action'], $target, $validated['reason'], (int) $validated['hours']);
        SecurityAudit::record($request, 'access_policy.created', ['policy_id' => $id, 'kind' => $validated['kind'], 'action' => $validated['action']]);

        return back()->with('status', 'Policy saved / تم حفظ السياسة');
    }

    public function revoke(Request $request, int $id)
    {
        abort_unless(DB::table('white_label_access_policies')->where('id', $id)->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]), 404);
        SecurityAudit::record($request, 'access_policy.revoked', ['policy_id' => $id]);

        return back()->with('status', 'Policy revoked / تم إلغاء السياسة');
    }

    public function acknowledge(Request $request, int $id)
    {
        abort_unless(DB::table('white_label_alerts')->where('id', $id)->update(['acknowledged_at' => now()]), 404);
        SecurityAudit::record($request, 'security_alert.acknowledged', ['alert_id' => $id]);

        return back()->with('status', 'Acknowledged / تمت المراجعة');
    }
}
