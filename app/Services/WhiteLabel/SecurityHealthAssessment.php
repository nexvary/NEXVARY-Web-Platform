<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Support\Brand;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class SecurityHealthAssessment
{
    public function evaluate(array $configuration, array $integrity): array
    {
        $checks = $configuration;
        $checks['source_integrity'] = $integrity['status'] === 'unconfigured' ? null : $integrity['status'] === 'unchanged';
        $checks['detection_enabled'] = (bool) app(MonitoringSettings::class)->read()['detection'];
        $checks['tls_certificate_checked'] = null;
        $checks['security_header_presence'] = null;
        $checks['dependency_advisory_check'] = null;
        $checks['external_backup_verified'] = null;
        $scan = DB::table('white_label_site_scans')->where('status', 'completed')->where('origin', Brand::profile()['origin'])->latest('id')->first();
        if ($scan && Carbon::parse($scan->updated_at)->greaterThan(now()->subDay())) {
            $results = json_decode($scan->results, true, flags: JSON_THROW_ON_ERROR);
            $checks['tls_certificate_checked'] = $results !== [] ? true : null;
            $headers = [];
            foreach ($results as $result) {
                foreach ($result['checks'] as $check) {
                    if (str_starts_with($check['code'], 'header_')) {
                        $headers[] = $check['passed'];
                    }
                }
            }
            $checks['security_header_presence'] = $headers === [] ? null : ! in_array(false, $headers, true);
        }
        $snapshot = DB::table('white_label_provider_snapshots')->where('provider', 'dependencies_osv')->latest('id')->first();
        if ($snapshot && Carbon::parse($snapshot->created_at)->greaterThan(now()->subDay())) {
            $data = json_decode($snapshot->data, true, flags: JSON_THROW_ON_ERROR);
            if (($data['lock_fingerprint'] ?? null) === hash_file('sha256', base_path('composer.lock'))) {
                $checks['dependency_advisory_check'] = ! empty($data['findings']) ? false : (empty($data['incomplete']) ? true : null);
            }
        }
        $measured = array_filter($checks, fn ($value): bool => $value !== null);
        $passed = count(array_filter($measured, fn (bool $value): bool => $value));

        return ['score' => $measured === [] ? null : (int) round(100 * $passed / count($measured)), 'measured' => count($measured), 'total' => count($checks), 'checks' => $checks];
    }
}
