<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Process\Process;

final class ReleaseUpdater
{
    public function status(): array
    {
        $binary = $this->phpBinary();

        return [
            'current_version' => $this->installer()->version(),
            'channel' => 'stable',
            'configured' => (string) config('updates.manifest_url') !== '',
            'manifest_url' => 'GitHub / nexvary/NEXVARY-Web-Platform',
            'can_install' => function_exists('proc_open') && is_executable($binary),
            'can_rollback' => $this->installer()->latest() !== [],
            'admin_prefix' => '/'.trim((string) config('nexvary.admin_prefix'), '/'),
            'locale' => app()->getLocale(),
        ];
    }

    public function check(): array
    {
        $url = (string) config('updates.manifest_url');
        $this->assertUrl($url, 'manifest');
        $response = $this->request($url)->get($url)->throw();
        $body = $response->body();
        if ($response->redirect() || strlen($body) > 256 * 1024) {
            throw new RuntimeException('Invalid update manifest response.');
        }
        $m = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        if (($m['format'] ?? '') !== CpanelReleaseInstaller::FORMAT || ($m['project'] ?? '') !== 'nexvary/NEXVARY-Web-Platform'
            || ! preg_match('/^\d+\.\d+\.\d+$/D', $m['version'] ?? '')
            || ! preg_match('/^[a-f0-9]{40}$/D', $m['commit'] ?? '')
            || ! preg_match('/^[a-f0-9]{64}$/D', $m['sha256'] ?? '')) {
            throw new RuntimeException('The update channel has no compatible verified v2 release.');
        }
        $this->assertUrl($m['download_url'] ?? '', 'asset');
        $version = $this->installer()->version();

        return [
            'current_version' => $version, 'available_version' => $m['version'],
            'update_available' => version_compare($m['version'], $version, '>'),
            'download_url' => $m['download_url'], 'sha256' => $m['sha256'], 'commit' => $m['commit'],
            'bytes' => is_int($m['bytes'] ?? null) && $m['bytes'] > 0 ? $m['bytes'] : null,
            'notes' => is_string($m['notes'] ?? null) ? mb_substr($m['notes'], 0, 4000) : null,
            'published_at' => $m['published_at'] ?? null,
        ];
    }

    public function install(array $release): array
    {
        if (! ($release['update_available'] ?? false) || ! version_compare($release['available_version'], $this->installer()->version(), '>')) {
            throw new RuntimeException('No newer compatible release.');
        }
        if (! $this->status()['can_install']) {
            throw new RuntimeException('A PHP CLI worker must be enabled during one-time setup.');
        }
        @set_time_limit(180);
        $directory = storage_path('app/updates');
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
        if (realpath($directory) !== $directory || glob($directory.'/download-*.zip')) {
            BackupAlert::sendOnce('recovery-review-required');
            throw new RuntimeException('Inspect unfinished download');
        }
        $archive = $directory.'/download-current.zip';
        $reservation = fopen($archive, 'xb');
        if (! $reservation) {
            throw new RuntimeException('Download already in progress');
        }
        fclose($reservation);
        try {
            $this->download($release['download_url'], $archive);

            if (isset($release['bytes']) && filesize($archive) !== $release['bytes']) {
                throw new RuntimeException('Incomplete package');
            }
            $result = $this->installer(true)->install($archive, $release);
            if (($result['cleanup'] ?? '') !== 'complete') {
                BackupAlert::sendOnce('cleanup-inspection');
            }

            return $result;
        } catch (\Throwable $error) {
            BackupAlert::sendOnce('installation-or-backup-failed');
            throw $error;
        } finally {
            if (is_file($archive)) {
                unlink($archive);
            }
        }
    }

    public function rollback(): array
    {
        if (! $this->status()['can_install']) {
            throw new RuntimeException('PHP CLI is not available.');
        }
        @set_time_limit(180);

        try {
            return $this->installer()->rollback();
        } catch (\Throwable $error) {
            BackupAlert::sendOnce('recovery-failed');
            throw $error;
        }
    }

    public function installer(bool $measure = false): CpanelReleaseInstaller
    {
        $root = rtrim(base_path(), '/');
        $defaultWeb = is_file(dirname($root).'/public_html/index.php') ? dirname($root).'/public_html' : public_path();
        $web = realpath((string) (config('updates.public_root') ?: $defaultWeb));
        if ($web === false) {
            throw new RuntimeException('Public root is not available.');
        }

        $limits = config('updates.backups', []);
        if ($measure) {
            $limits = StorageHealthMonitor::account($limits, config('updates.uapi'));
        }

        return new CpanelReleaseInstaller($root, $web, storage_path('app/updates'), function () use ($root): void {
            foreach ([['config:clear'], ['route:clear'], ['view:clear'], ['config:cache'], ['route:cache'], ['view:cache']] as $args) {
                $process = new Process(array_merge([$this->phpBinary(), $root.'/artisan'], $args), $root);
                $process->setTimeout(45);
                if ($process->run() !== 0) {
                    throw new RuntimeException('Release cache verification failed.');
                }
            }
            // A fresh PHP process loads the newly installed vendor and application.
            // Check database connectivity and raw server-rendered public HTML, without sending a contact message.
            $probe = <<<'PROBE'
require $argv[1].'/vendor/autoload.php';
$app = require $argv[1].'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$app->make('db')->connection()->getPdo();
Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance::except(['*']);
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);
$request=Illuminate\Http\Request::create(rtrim((string)config('app.url'),'/').'/', 'GET');
$response=$kernel->handle($request);
$html=(string)$response->getContent();
$ok=$response->getStatusCode()===200 && preg_match_all('/<title>.*?<\/title>/is',$html)===1 && str_contains($html,'rel="canonical"');
$kernel->terminate($request,$response);
exit($ok?0:1);
PROBE;
            $process = new Process([$this->phpBinary(), '-r', $probe, $root], $root);
            $process->setTimeout(45);
            if ($process->run() !== 0) {
                throw new RuntimeException('Fresh-process application health check failed.');
            }
        }, (string) config('app.key'), $limits, $measure && config('backup.key_file') ? new FullBackup : null);
    }

    private function phpBinary(): string
    {
        return (string) (config('updates.php_binary') ?: (PHP_SAPI === 'cli' ? PHP_BINARY : dirname(PHP_BINARY).'/php'));
    }

    private function request(string $url): PendingRequest
    {
        $request = Http::withoutRedirecting()->connectTimeout(10)->timeout((int) config('updates.timeout', 30));
        // Never forward a repository token to GitHub's signed asset/CDN redirect.
        if (parse_url($url, PHP_URL_HOST) === 'api.github.com') {
            $request = $request->withHeaders(['Accept' => 'application/vnd.github.raw+json', 'X-GitHub-Api-Version' => '2022-11-28']);
            if (filled(config('updates.github_token'))) {
                $request = $request->withToken((string) config('updates.github_token'));
            }
        }

        return $request;
    }

    private function download(string $url, string $path): void
    {
        $this->assertUrl($url, 'asset');
        $maximum = min(220, max(1, (int) config('updates.max_archive_mb', 100))) * 1024 * 1024;
        for ($hop = 0; $hop < 4; $hop++) {
            // Large release assets need a separate, bounded transfer budget on shared hosting.
            $request = $this->request($url)
                ->timeout(min(300, max(30, (int) config('updates.download_timeout', 180))))
                ->replaceHeaders(['Accept' => 'application/octet-stream']);
            $response = $request->withOptions([
                'sink' => $path,
                'progress' => static function ($total, $downloaded) use ($maximum): void {
                    if ($total > $maximum || $downloaded > $maximum) {
                        throw new RuntimeException('Update download exceeds size limit.');
                    }
                },
            ])->get($url)->throw();
            if (! $response->redirect()) {
                if (! is_file($path) || filesize($path) > $maximum) {
                    throw new RuntimeException('Invalid downloaded archive.');
                }
                chmod($path, 0600);

                return;
            }
            $url = (string) $response->header('Location');
            $this->assertUrl($url, 'redirect');
        }
        throw new RuntimeException('Too many download redirects.');
    }

    private function assertUrl(string $url, string $kind): void
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['fragment']) || (isset($parts['port']) && $parts['port'] !== 443)) {
            throw new RuntimeException('Unsafe release URL.');
        }
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        $repo = '/repos/nexvary/NEXVARY-Web-Platform/';
        $ok = match ($kind) {
            'manifest' => $host === 'api.github.com' && $path === $repo.'contents/update-manifest.json',
            'asset' => $host === 'api.github.com' && preg_match('~^'.preg_quote($repo, '~').'releases/assets/[0-9]+$~D', $path),
            'redirect' => in_array($host, ['release-assets.githubusercontent.com', 'objects.githubusercontent.com'], true),
            default => false,
        };
        if (! $ok) {
            throw new RuntimeException('Release URL is outside the configured project.');
        }
    }
}
