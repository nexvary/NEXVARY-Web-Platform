<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Support\Brand;
use Illuminate\Support\Facades\Http;

final class PageSpeedMetrics
{
    public function __construct(private readonly IntegrationVault $vault) {}

    public function measure(): array
    {
        $key = $this->vault->read('pagespeed')['key'] ?? null;
        $origin = Brand::profile()['origin'];
        if (! $key || ! str_starts_with($origin, 'https://')) {
            throw new ProviderUnavailable('Configure a PageSpeed API key and an HTTPS installation origin first.');
        }
        $response = Http::timeout(60)->withOptions(['allow_redirects' => false])->get('https://www.googleapis.com/pagespeedonline/v5/runPagespeed', [
            'key' => $key, 'url' => $origin.'/', 'strategy' => 'mobile', 'category' => 'performance',
            'fields' => 'id,analysisUTCTimestamp,lighthouseResult(categories/performance/score,audits/largest-contentful-paint/numericValue,audits/cumulative-layout-shift/numericValue,audits/total-blocking-time/numericValue)',
        ]);
        if (! $response->successful() || ! is_numeric($response->json('lighthouseResult.categories.performance.score'))) {
            throw new ProviderUnavailable('PageSpeed measurement failed. Check quota, API enablement and origin availability.');
        }
        $data = [
            'url' => $origin.'/', 'strategy' => 'mobile', 'source' => 'google_pagespeed',
            'measured_at' => $response->json('analysisUTCTimestamp'),
            'lab' => ['score' => (float) $response->json('lighthouseResult.categories.performance.score') * 100,
                'lcp_ms' => $response->json('lighthouseResult.audits.largest-contentful-paint.numericValue'),
                'cls' => $response->json('lighthouseResult.audits.cumulative-layout-shift.numericValue'),
                'tbt_ms' => $response->json('lighthouseResult.audits.total-blocking-time.numericValue')],
            'field' => null, 'field_status' => 'unavailable',
        ];
        $crux = Http::timeout(20)->withOptions(['allow_redirects' => false])->post('https://chromeuxreport.googleapis.com/v1/records:queryRecord?key='.rawurlencode($key), ['origin' => $origin, 'formFactor' => 'PHONE']);
        if ($crux->successful() && is_array($crux->json('record.metrics'))) {
            $data['field_status'] = 'available';
            $data['field'] = [
                'source' => 'crux_origin_phone_p75', 'period' => $crux->json('record.collectionPeriod'),
                'lcp_ms' => $crux->json('record.metrics.largest_contentful_paint.percentiles.p75'),
                'inp_ms' => $crux->json('record.metrics.interaction_to_next_paint.percentiles.p75'),
                'cls' => $crux->json('record.metrics.cumulative_layout_shift.percentiles.p75'),
            ];
        }
        $this->vault->snapshot('pagespeed', $data);

        return $data;
    }
}
