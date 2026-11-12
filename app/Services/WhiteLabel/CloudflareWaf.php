<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Services\WhiteLabel\Contracts\WafProvider;
use App\Support\Brand;
use Illuminate\Support\Facades\Http;

final class CloudflareWaf implements WafProvider
{
    public function __construct(private readonly IntegrationVault $vault) {}

    public function inspect(): array
    {
        $credentials = $this->vault->read('cloudflare');
        if (! $credentials || ! preg_match('/^[a-f0-9]{32}$/D', $credentials['zone'] ?? '')) {
            throw new ProviderUnavailable('Configure a valid Cloudflare zone and scoped read token first.');
        }
        $client = Http::withToken($credentials['token'])->acceptJson()->timeout(15)->withOptions(['allow_redirects' => false]);
        $url = 'https://api.cloudflare.com/client/v4/zones/'.$credentials['zone'];
        $zone = $client->get($url);
        $domain = $zone->json('result.name');
        $host = parse_url(Brand::profile()['origin'], PHP_URL_HOST);
        if (! $zone->successful() || ! $zone->json('success') || ! is_string($domain) || ($host !== $domain && ! str_ends_with((string) $host, '.'.$domain))) {
            throw new ProviderUnavailable('Cloudflare zone access failed or the zone does not match this installation.');
        }
        $rules = $client->get($url.'/rulesets/phases/http_request_firewall_custom/entrypoint');
        $available = $rules->successful() && $rules->json('success');
        $data = [
            'domain' => $domain, 'zone_status' => $zone->json('result.status'), 'mode' => 'read_only',
            'custom_rules_visible' => (bool) $available,
            'limitation' => $available ? null : 'Unavailable for this token, zone configuration or plan. No rules were modified.',
            'rules' => $available ? collect($rules->json('result.rules', []))->take(200)->map(fn (array $rule): array => [
                'id' => (string) ($rule['id'] ?? ''), 'action' => (string) ($rule['action'] ?? ''), 'enabled' => (bool) ($rule['enabled'] ?? false),
            ])->all() : [],
        ];
        $this->vault->snapshot('cloudflare', $data);

        return $data;
    }
}
