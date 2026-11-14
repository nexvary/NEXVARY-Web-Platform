<?php

declare(strict_types=1);

namespace App\Services\Deployment;

use App\Services\WhiteLabel\Contracts\DnsResolver;
use App\Services\WhiteLabel\SafeSiteClient;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class ProjectHealthCheck
{
    public function __construct(
        private readonly DnsResolver $dns,
        private readonly SafeSiteClient $safeClient,
    ) {}

    public function assertAllowedUrl(string $url): void
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $suffix = strtolower(trim((string) config('deployments.allowed_host_suffix', 'nexvary.com'), '.'));
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || $suffix === ''
            || ! ($host === $suffix || str_ends_with($host, '.'.$suffix))
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
            || (isset($parts['port']) && $parts['port'] !== 443)) {
            throw new RuntimeException('Project URLs must use HTTPS on the configured NEXVARY domain, without credentials or nonstandard ports.');
        }
    }

    public function get(string $url): Response
    {
        $this->assertAllowedUrl($url);

        if (! extension_loaded('curl')) {
            throw new RuntimeException('The cURL extension is required for a pinned health check.');
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $addresses = $this->dns->addresses($host);
        if ($addresses === []) {
            throw new RuntimeException('Project hostname did not resolve.');
        }
        foreach ($addresses as $address) {
            if (! $this->safeClient->publicAddress($address)) {
                throw new RuntimeException('Project hostname resolves to a private or reserved network.');
            }
        }
        $address = str_contains($addresses[0], ':') ? '['.$addresses[0].']' : $addresses[0];
        $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(10)
            ->withOptions([
                'verify' => true, 'proxy' => '', 'stream' => true,
                'curl' => [CURLOPT_RESOLVE => [$host.':443:'.$address], CURLOPT_PROTOCOLS => CURLPROTO_HTTPS],
            ])->get($url);
        // Only the status is needed; do not download an unbounded health response body.
        $response->toPsrResponse()->getBody()->close();

        return $response;
    }
}
