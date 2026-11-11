<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use Illuminate\Support\Facades\Http;

final class DependencyAdvisories
{
    public function run(): array
    {
        $path = base_path('composer.lock');
        if (! is_file($path) || filesize($path) > 2097152) {
            throw new ProviderUnavailable('A bounded production Composer lockfile is required.');
        }
        $lock = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $packages = [];
        $skipped = 0;
        foreach ($lock['packages'] ?? [] as $package) {
            $name = $package['name'] ?? '';
            $version = ltrim($package['version'] ?? '', 'v');
            if (! preg_match('~^[a-z0-9_.-]+/[a-z0-9_.-]+$~D', $name) || ! preg_match('/^[0-9]+\.[0-9]+(?:\.[0-9]+)?[A-Za-z0-9.+-]*$/D', $version)) {
                $skipped++;

                continue;
            }
            $packages[] = ['package' => ['name' => $name, 'ecosystem' => 'Packagist'], 'version' => $version];
        }
        if ($packages === [] || count($packages) > 500) {
            throw new ProviderUnavailable('Dependency query must contain between 1 and 500 exact production package versions.');
        }
        $response = Http::acceptJson()->timeout(30)->withOptions(['allow_redirects' => false])->post('https://api.osv.dev/v1/querybatch', ['queries' => $packages]);
        $results = $response->json('results');
        if (! $response->successful() || ! is_array($results) || count($results) !== count($packages)) {
            throw new ProviderUnavailable('OSV advisory lookup failed. No clean result was recorded.');
        }
        $findings = [];
        $incomplete = $skipped > 0;
        foreach ($results as $index => $result) {
            $incomplete = $incomplete || ! empty($result['next_page_token']);
            foreach ($result['vulns'] ?? [] as $vulnerability) {
                $id = $vulnerability['id'] ?? '';
                if (! is_string($id) || ! preg_match('/^[A-Za-z0-9._-]{1,100}$/D', $id)) {
                    $incomplete = true;

                    continue;
                }
                $findings[] = ['package' => $packages[$index]['package']['name'], 'version' => $packages[$index]['version'], 'id' => $id, 'severity' => 'not_rated'];
                app(SecurityAlerts::class)->raise('dependency_advisory', 'warning', $id.'|'.$packages[$index]['package']['name']);
            }
        }
        $data = ['lock_fingerprint' => hash_file('sha256', $path), 'source' => 'osv', 'ecosystem' => 'Packagist', 'package_count' => count($packages), 'skipped_packages' => $skipped, 'incomplete' => $incomplete, 'findings' => $findings];
        app(IntegrationVault::class)->snapshot('dependencies_osv', $data);

        return $data;
    }
}
