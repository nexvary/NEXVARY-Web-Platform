<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Services\WhiteLabel\Contracts\DnsResolver;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\IpUtils;

final class SafeSiteClient
{
    public function __construct(private readonly DnsResolver $dns) {}

    public function get(string $url, string $origin, array $paths, int $limit = 524288): array
    {
        $parts = parse_url($url);
        $base = parse_url($origin);
        if (! extension_loaded('curl') || ! is_array($parts) || ! is_array($base)
            || ($parts['scheme'] ?? '') !== 'https' || ($base['scheme'] ?? '') !== 'https'
            || ($parts['host'] ?? null) !== ($base['host'] ?? null) || ($parts['port'] ?? 443) !== 443 || ($base['port'] ?? 443) !== 443
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
            || ! in_array($parts['path'] ?? '/', $paths, true)
            || (isset($parts['query']) && ! preg_match('/^lang=(en|ar|tr|ru|de|it|es)$/D', $parts['query']))) {
            throw new ProviderUnavailable('Scan URL is outside the authorized HTTPS scope.');
        }
        $host = $parts['host'];
        if (! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || ! str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP) || strlen($host) > 253) {
            throw new ProviderUnavailable('A public DNS hostname is required.');
        }
        $addresses = $this->dns->addresses($host);
        if ($addresses === []) {
            throw new ProviderUnavailable('Scan hostname did not resolve.');
        }
        foreach ($addresses as $address) {
            if (! $this->publicAddress($address)) {
                throw new ProviderUnavailable('Scan hostname resolves to a private or reserved network.');
            }
        }
        $address = str_contains($addresses[0], ':') ? '['.$addresses[0].']' : $addresses[0];
        $started = microtime(true);
        $response = Http::accept('text/html,application/xml,text/plain')->withUserAgent('CorporatePlatform-AuthorizedAudit/1.0')
            ->timeout(8)->connectTimeout(4)->withOptions([
                'allow_redirects' => false, 'verify' => true, 'proxy' => '', 'stream' => true,
                // Pin the already-validated address so DNS cannot rebind between check and connect.
                'curl' => [CURLOPT_RESOLVE => [$host.':443:'.$address], CURLOPT_PROTOCOLS => CURLPROTO_HTTPS],
            ])->get($url);
        $stream = $response->toPsrResponse()->getBody();
        $body = '';
        try {
            while (! $stream->eof()) {
                $body .= $stream->read(min(8192, $limit + 1 - strlen($body)));
                if (strlen($body) > $limit) {
                    throw new ProviderUnavailable('Scan response exceeded the bounded body limit.');
                }
            }
        } finally {
            $stream->close();
        }
        $headers = [];
        foreach (['location', 'content-type', 'content-security-policy', 'strict-transport-security', 'x-content-type-options', 'x-frame-options', 'referrer-policy', 'x-robots-tag'] as $header) {
            $headers[$header] = $response->header($header);
        }

        return ['status' => $response->status(), 'headers' => $headers, 'body' => $body, 'response_ms' => (int) round((microtime(true) - $started) * 1000)];
    }

    public function publicAddress(string $address): bool
    {
        if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }
        if (str_contains($address, ':')) {
            return IpUtils::checkIp($address, '2000::/3') && ! IpUtils::checkIp($address, ['2001::/23', '2001:db8::/32', '2002::/16']);
        }

        return ! IpUtils::checkIp($address, ['0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12', '192.0.0.0/24', '192.0.2.0/24', '192.168.0.0/16', '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4']);
    }
}
