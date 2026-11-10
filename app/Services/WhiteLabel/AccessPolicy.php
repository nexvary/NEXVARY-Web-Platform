<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\IpUtils;

final class AccessPolicy
{
    public function hash(string $target): string
    {
        if (filter_var($target, FILTER_VALIDATE_IP)) {
            $target = inet_ntop(inet_pton($target));
        }

        return hash_hmac('sha256', $target, (string) config('app.key'));
    }

    public function ip(Request $request): string
    {
        $peer = (string) $request->server('REMOTE_ADDR');
        $trusted = config('white-label.trusted_country_proxies', []);
        $forwarded = $request->header('CF-Connecting-IP');
        if ($trusted !== [] && IpUtils::checkIp($peer, $trusted) && is_string($forwarded) && filter_var($forwarded, FILTER_VALIDATE_IP)) {
            return inet_ntop(inet_pton($forwarded));
        }

        return (string) $request->ip();
    }

    public function country(Request $request): ?string
    {
        // Never trust a country header from a direct visitor or an unconfigured proxy.
        $peer = (string) $request->server('REMOTE_ADDR');
        $trusted = config('white-label.trusted_country_proxies', []);
        if ($trusted === [] || ! IpUtils::checkIp($peer, $trusted)) {
            return null;
        }
        $country = strtoupper((string) $request->header('CF-IPCountry'));

        return preg_match('/^[A-Z]{2}$/D', $country) && ! in_array($country, ['XX', 'T1'], true) ? $country : null;
    }

    public function decision(Request $request, ?string $country): string
    {
        $admin = trim((string) config('nexvary.admin_prefix'), '/');
        $auth = trim((string) config('fortify.prefix'), '/');
        if ($request->user()?->role === 'owner' || $request->is($admin, $admin.'/*', $auth, $auth.'/*', 'up', 'health', '.well-known/*')) {
            return 'allow';
        }
        $rules = DB::table('white_label_access_policies')->whereNull('revoked_at')->where('expires_at', '>', now())->get();
        $ipRules = $rules->where('kind', 'ip')->where('target_hash', $this->hash($this->ip($request)));
        if ($ipRules->contains('action', 'allow')) {
            return 'allow';
        }
        if ($ipRules->contains('action', 'block')) {
            return 'block';
        }
        $countries = $rules->where('kind', 'country');
        $matches = $country ? $countries->where('target_hash', $this->hash($country)) : collect();
        if ($matches->contains('action', 'block')) {
            return 'block';
        }
        if ($countries->contains('action', 'allow') && ! $matches->contains('action', 'allow')) {
            return 'block';
        }

        return $ipRules->contains('action', 'monitor') || $matches->contains('action', 'monitor') ? 'monitor' : 'allow';
    }

    public function create(string $kind, string $action, string $target, string $reason, int $hours): int
    {
        if ($kind === 'ip') {
            $target = inet_ntop(inet_pton($target));
        }

        return DB::table('white_label_access_policies')->insertGetId([
            'kind' => $kind, 'action' => $action, 'target_hash' => $this->hash($target),
            'target_encrypted' => Crypt::encryptString($target), 'reason' => $reason,
            'expires_at' => now()->addHours($hours), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
