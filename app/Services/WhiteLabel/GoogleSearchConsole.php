<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Support\Brand;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class GoogleSearchConsole
{
    public const SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';

    public function __construct(private readonly IntegrationVault $vault) {}

    public function configured(): bool
    {
        return filled(config('white-label.google_client_id')) && filled(config('white-label.google_client_secret')) && str_starts_with((string) config('white-label.google_redirect_uri'), 'https://');
    }

    public function authorizationUrl(string $state, string $challenge): string
    {
        if (! $this->configured()) {
            throw new ProviderUnavailable('Google OAuth is not configured by the deployment administrator.');
        }

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('white-label.google_client_id'), 'redirect_uri' => config('white-label.google_redirect_uri'),
            'response_type' => 'code', 'scope' => self::SCOPE, 'access_type' => 'offline', 'prompt' => 'consent',
            'state' => $state, 'code_challenge' => $challenge, 'code_challenge_method' => 'S256',
        ]);
    }

    public function exchange(string $code, string $verifier): void
    {
        if (! $this->configured()) {
            throw new ProviderUnavailable('Google OAuth is not configured.');
        }
        $response = Http::asForm()->timeout(20)->withOptions(['allow_redirects' => false])->post('https://oauth2.googleapis.com/token', [
            'client_id' => config('white-label.google_client_id'), 'client_secret' => config('white-label.google_client_secret'),
            'redirect_uri' => config('white-label.google_redirect_uri'), 'grant_type' => 'authorization_code', 'code' => $code, 'code_verifier' => $verifier,
        ]);
        if (! $response->successful() || ! is_string($response->json('access_token'))) {
            throw new ProviderUnavailable('Google authorization failed. Reconnect using the configured callback URL.');
        }
        $scope = $response->json('scope', self::SCOPE);
        if (! in_array(self::SCOPE, explode(' ', (string) $scope), true)) {
            throw new ProviderUnavailable('Required read-only Search Console permission was not granted.');
        }
        $this->vault->save('search_console', [
            'access_token' => $response->json('access_token'), 'refresh_token' => $response->json('refresh_token'),
            'expires_at' => now()->addSeconds(max(60, (int) $response->json('expires_in', 3600)))->timestamp,
        ]);
    }

    private function client(): PendingRequest
    {
        $tokens = $this->vault->read('search_console');
        if (! $tokens) {
            throw new ProviderUnavailable('Connect Search Console first.');
        }
        if (($tokens['expires_at'] ?? 0) <= now()->addMinute()->timestamp) {
            if (empty($tokens['refresh_token'])) {
                throw new ProviderUnavailable('Search Console session expired. Reconnect Google.');
            }
            $response = Http::asForm()->timeout(20)->withOptions(['allow_redirects' => false])->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('white-label.google_client_id'), 'client_secret' => config('white-label.google_client_secret'),
                'grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token'],
            ]);
            if (! $response->successful() || ! is_string($response->json('access_token'))) {
                throw new ProviderUnavailable('Search Console token refresh failed. Reconnect Google.');
            }
            $tokens['access_token'] = $response->json('access_token');
            $tokens['refresh_token'] = $response->json('refresh_token') ?: $tokens['refresh_token'];
            $tokens['expires_at'] = now()->addSeconds(max(60, (int) $response->json('expires_in', 3600)))->timestamp;
            $this->vault->save('search_console', $tokens);
        }

        return Http::withToken($tokens['access_token'])->acceptJson()->timeout(20)->withOptions(['allow_redirects' => false]);
    }

    public function properties(): array
    {
        $response = $this->client()->get('https://www.googleapis.com/webmasters/v3/sites');
        if (! $response->successful()) {
            throw new ProviderUnavailable('Search Console properties are unavailable. Check API enablement and permission.');
        }
        $origin = Brand::profile()['origin'];
        $host = parse_url($origin, PHP_URL_HOST);

        return collect($response->json('siteEntry', []))->filter(function (array $site) use ($origin, $host): bool {
            $property = $site['siteUrl'] ?? '';
            if (! in_array($site['permissionLevel'] ?? '', ['siteOwner', 'siteFullUser', 'siteRestrictedUser'], true)) {
                return false;
            }
            if (str_starts_with($property, 'sc-domain:')) {
                $domain = substr($property, 10);

                return $domain !== '' && ($host === $domain || str_ends_with((string) $host, '.'.$domain));
            }

            return rtrim($property, '/') === $origin;
        })->pluck('siteUrl')->values()->all();
    }

    public function inspect(string $property): array
    {
        if (! in_array($property, $this->properties(), true)) {
            throw new ProviderUnavailable('Choose an authorized property matching this installation.');
        }
        $url = Brand::profile()['origin'].'/';
        $response = $this->client()->post('https://searchconsole.googleapis.com/v1/urlInspection/index:inspect', ['inspectionUrl' => $url, 'siteUrl' => $property, 'languageCode' => 'en-US']);
        $status = $response->json('inspectionResult.indexStatusResult');
        if (! $response->successful() || ! is_array($status)) {
            throw new ProviderUnavailable('Google URL Inspection is unavailable for this property, quota or indexed URL.');
        }
        $data = ['url' => $url, 'property' => $property, 'source' => 'google_indexed_version', 'status' => array_intersect_key($status, array_flip(['verdict', 'coverageState', 'robotsTxtState', 'indexingState', 'pageFetchState', 'lastCrawlTime', 'googleCanonical', 'userCanonical']))];
        $this->vault->snapshot('search_console_inspection', $data);

        return $data;
    }

    public function sync(string $property): array
    {
        if (! in_array($property, $this->properties(), true)) {
            throw new ProviderUnavailable('Choose an authorized property matching this installation.');
        }
        $end = now()->subDays(3)->toDateString();
        $start = now()->subDays(30)->toDateString();
        $data = ['property' => $property, 'start' => $start, 'end' => $end, 'source' => 'google_search_console', 'row_limit' => 250];
        foreach (['summary' => [], 'queries' => ['query'], 'pages' => ['page']] as $key => $dimensions) {
            $response = $this->client()->post('https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($property).'/searchAnalytics/query', [
                'startDate' => $start, 'endDate' => $end, 'dimensions' => $dimensions, 'rowLimit' => 250, 'dataState' => 'final',
            ]);
            if (! $response->successful()) {
                throw new ProviderUnavailable('Search Console query failed. No partial snapshot was saved.');
            }
            $data[$key] = collect($response->json('rows', []))->take(250)->map(fn (array $row): array => [
                'keys' => array_map(fn ($value): string => mb_substr((string) $value, 0, 500), (array) ($row['keys'] ?? [])),
                'clicks' => (float) ($row['clicks'] ?? 0), 'impressions' => (float) ($row['impressions'] ?? 0),
                'ctr' => (float) ($row['ctr'] ?? 0), 'position' => (float) ($row['position'] ?? 0),
            ])->all();
        }
        $tokens = $this->vault->read('search_console');
        $tokens['selected_property'] = $property;
        $this->vault->save('search_console', $tokens);
        $this->vault->snapshot('search_console', $data);

        return $data;
    }
}
