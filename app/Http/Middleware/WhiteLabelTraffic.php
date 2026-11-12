<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\WhiteLabel\AccessPolicy;
use App\Services\WhiteLabel\MonitoringSettings;
use App\Services\WhiteLabel\SecurityAlerts;
use App\Support\Brand;
use App\Support\SiteTools;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

final class WhiteLabelTraffic
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! SiteTools::enabled() || ! Schema::hasTable('white_label_access_policies')) {
            return $next($request);
        }
        $policy = app(AccessPolicy::class);
        $settings = app(MonitoringSettings::class)->read();
        $country = $policy->country($request);
        $decision = $policy->decision($request, $country);
        $request->attributes->set('white_label_country', $country);
        $request->attributes->set('white_label_decision', $decision);
        if ($decision === 'block') {
            return response('Access policy restricted this request / تم تقييد الطلب بسياسة الوصول', 403);
        }
        $admin = trim((string) config('nexvary.admin_prefix'), '/');
        $auth = trim((string) config('fortify.prefix'), '/');
        $public = ! $request->is($admin, $admin.'/*', $auth, $auth.'/*', 'up', 'health', '.well-known/*') && $request->user()?->role !== 'owner';
        if ($settings['detection'] && $public) {
            $key = 'white-label-traffic:'.$policy->hash($policy->ip($request));
            if (RateLimiter::tooManyAttempts($key, $settings['request_limit'])) {
                $request->attributes->set('white_label_decision', 'rate_limit');

                return response('Too many requests / طلبات كثيرة', 429)->header('Retry-After', (string) RateLimiter::availableIn($key));
            }
            RateLimiter::hit($key, 60);
        }

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! SiteTools::enabled() || ! Schema::hasTable('white_label_request_metrics')) {
            return;
        }
        $settings = app(MonitoringSettings::class)->read();
        $policy = app(AccessPolicy::class);
        $hash = $policy->hash($policy->ip($request).'|'.now()->toDateString());
        $status = $response->getStatusCode();
        $decision = $request->attributes->get('white_label_decision', 'allow');
        $authPrefix = trim((string) config('fortify.prefix'), '/');
        $failedLogin = $request->is($authPrefix.'/login') && $request->isMethod('POST') && ($request->attributes->get('white_label_login_failed') === true || in_array($status, [401, 422, 429], true));
        $kind = match (true) {
            $decision === 'block' => 'policy_block',
            $decision === 'rate_limit' => 'request_rate',
            $failedLogin => 'login_failure',
            $request->attributes->get('white_label_upload_rejected') === true => 'upload_rejected',
            $status === 404 => 'endpoint_not_found',
            $status === 403 => 'authorization_denied',
            $decision === 'monitor' => 'policy_monitor',
            default => null,
        };
        if ($settings['detection'] && $kind) {
            DB::table('white_label_security_events')->insert(['kind' => $kind, 'actor_hash' => $hash, 'status' => $status, 'created_at' => now()]);
            if (in_array($kind, ['login_failure', 'request_rate', 'authorization_denied', 'upload_rejected', 'endpoint_not_found'], true)) {
                $key = 'white-label-signal:'.$kind.':'.$hash;
                $attempts = RateLimiter::hit($key, 300);
                if ($attempts >= ($kind === 'endpoint_not_found' ? 10 : 5)) {
                    app(SecurityAlerts::class)->raise($kind, 'warning', $hash);
                }
            }
        }
        if (! $settings['analytics'] || $request->headers->get('DNT') === '1' || ! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return;
        }
        $admin = trim((string) config('nexvary.admin_prefix'), '/');
        if ($request->is($admin, $admin.'/*', $authPrefix, $authPrefix.'/*', 'brand-assets/*', 'up', 'health', '.well-known/*')) {
            return;
        }
        $agent = strtolower((string) $request->userAgent());
        $path = $request->getPathInfo();
        $referrer = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        DB::table('white_label_request_metrics')->insert([
            'visitor_hash' => $hash, 'surface' => array_key_exists($path, Brand::paths()) ? $path : '[other]',
            'country' => $request->attributes->get('white_label_country'),
            'device' => preg_match('/mobile|android|iphone/', $agent) ? 'mobile' : 'desktop',
            'referrer_host' => is_string($referrer) && preg_match('/^[a-z0-9.-]{1,253}$/iD', $referrer) ? strtolower($referrer) : null,
            'status' => $status, 'bot' => (bool) preg_match('/bot|crawler|spider/', $agent),
            'blocked' => in_array($decision, ['block', 'rate_limit'], true), 'created_at' => now(),
        ]);
    }
}
