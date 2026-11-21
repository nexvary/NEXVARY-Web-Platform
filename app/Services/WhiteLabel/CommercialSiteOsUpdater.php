<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Support\CpanelReleaseInstaller;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * SiteOS customer update system — entirely separate from the corporate update channel.
 *
 * Works ONLY when WHITE_LABEL_ENABLED=true. Validates license update entitlement before
 * downloading or applying any release. The signed manifest and archive use SiteOS-specific
 * identifiers (project: nexvary-siteos, format: siteos-v1) so a corporate manifest can
 * never accidentally trigger a customer update.
 */
final class CommercialSiteOsUpdater
{
    public const PROJECT = 'nexvary-siteos';

    public const MANIFEST_FORMAT = 'siteos-v1';

    public const INSTALLER_FORMAT = 'siteos-cpanel-v1';

    public const MANIFEST_FILE = 'siteos-update-manifest.json';

    public const MARKER_FILE = 'SITEOS-RELEASE.json';

    public const PACKAGE_APP_DIR = 'siteos_app';

    public function __construct(
        private readonly SignedLicense $license,
        private readonly SignedCommercialRelease $releaseVerifier,
    ) {}

    public function status(): array
    {
        $licenseStatus = $this->license->status();
        $binary = $this->phpBinary();

        return [
            'current_version'  => $this->installedVersion(),
            'channel'          => 'siteos-stable',
            'configured'       => (string) config('white-label.siteos_manifest_url', '') !== '',
            'manifest_url'     => 'SiteOS update channel',
            'can_install'      => function_exists('proc_open') && is_executable($binary),
            'can_rollback'     => $this->safeLatest(),
            'admin_prefix'     => '/'.trim((string) config('nexvary.admin_prefix'), '/'),
            'locale'           => app()->getLocale(),
            'license'          => $licenseStatus,
            'updates_entitled' => $licenseStatus['updates_active'] ?? false,
        ];
    }

    public function check(): array
    {
        $this->assertEntitled();

        $url = (string) config('white-label.siteos_manifest_url', '');
        if ($url === '') {
            throw new RuntimeException('SiteOS update channel is not configured. Set WHITE_LABEL_SITEOS_MANIFEST_URL in your environment.');
        }

        $response = Http::withoutRedirecting()
            ->connectTimeout(10)
            ->timeout((int) config('updates.timeout', 30))
            ->get($url)->throw();

        $body = $response->body();
        if ($response->redirect() || strlen($body) > 256 * 1024) {
            throw new RuntimeException('Invalid SiteOS update manifest response.');
        }

        $m = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        if (($m['format'] ?? '') !== self::MANIFEST_FORMAT || ($m['project'] ?? '') !== self::PROJECT) {
            throw new RuntimeException('Update channel returned an incompatible manifest format.');
        }

        $descriptor = (string) ($m['descriptor'] ?? '');
        $signature  = (string) ($m['signature'] ?? '');
        $release    = $this->releaseVerifier->verifyDescriptor($descriptor, $signature);

        $downloadUrl = (string) ($m['download_url'] ?? '');
        $version = $this->installedVersion();

        return [
            'current_version'   => $version,
            'available_version' => (string) $release['available_version'],
            'update_available'  => version_compare((string) $release['available_version'], $version, '>'),
            'download_url'      => $downloadUrl,
            'sha256'            => (string) $release['sha256'],
            'commit'            => (string) $release['commit'],
            'descriptor'        => $descriptor,
            'signature'         => $signature,
            'notes'             => is_string($m['notes'] ?? null) ? mb_substr((string) $m['notes'], 0, 4000) : null,
            'published_at'      => $m['published_at'] ?? null,
        ];
    }

    public function install(array $checked): array
    {
        $this->assertEntitled();

        if (! ($checked['update_available'] ?? false)
            || ! version_compare((string) $checked['available_version'], $this->installedVersion(), '>')) {
            throw new RuntimeException('No newer compatible release to install.');
        }

        if (! $this->status()['can_install']) {
            throw new RuntimeException('PHP CLI must be enabled on this hosting account before installing updates.');
        }

        $release = $this->releaseVerifier->verifyDescriptor(
            (string) $checked['descriptor'],
            (string) $checked['signature'],
        );

        @set_time_limit(300);
        $directory = storage_path('app/siteos-updates');
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
        $archive = $directory.'/siteos-dl-'.bin2hex(random_bytes(12)).'.zip';

        try {
            $this->download((string) $checked['download_url'], $archive, (string) $release['sha256']);

            return $this->installer()->install($archive, $release);
        } finally {
            if (is_file($archive)) {
                unlink($archive);
            }
        }
    }

    public function rollback(): array
    {
        if (! $this->status()['can_install']) {
            throw new RuntimeException('PHP CLI is not available for rollback.');
        }
        @set_time_limit(180);

        return $this->installer()->rollback();
    }

    private function assertEntitled(): void
    {
        if (! $this->license->updatesActive()) {
            throw new RuntimeException('Update entitlement has expired. Please renew your SiteOS license to receive updates.');
        }
    }

    private function installedVersion(): string
    {
        try {
            return $this->installer()->version();
        } catch (\Throwable) {
            return '0.3.0-dev';
        }
    }

    private function safeLatest(): bool
    {
        try {
            return $this->installer()->latest() !== [];
        } catch (\Throwable) {
            return false;
        }
    }

    private function installer(): CpanelReleaseInstaller
    {
        $root = rtrim(base_path(), '/');
        $defaultWeb = is_file(dirname($root).'/public_html/index.php')
            ? dirname($root).'/public_html'
            : public_path();
        $web = realpath((string) (config('white-label.public_root') ?: $defaultWeb));
        if ($web === false) {
            throw new RuntimeException('Public root directory is not available.');
        }

        return new CpanelReleaseInstaller(
            appRoot:         $root,
            webRoot:         $web,
            workRoot:        storage_path('app/siteos-updates'),
            healthCheck:     $this->healthCheck($root),
            packageApp:      self::PACKAGE_APP_DIR,
            project:         self::PROJECT,
            format:          self::INSTALLER_FORMAT,
            manifestName:    self::MANIFEST_FILE,
            markerName:      self::MARKER_FILE,
            fallbackVersion: '0.3.0-dev',
        );
    }

    private function healthCheck(string $root): \Closure
    {
        $binary = $this->phpBinary();

        return static function () use ($root, $binary): void {
            foreach ([['config:clear'], ['route:clear'], ['view:clear'], ['config:cache'], ['route:cache'], ['view:cache']] as $args) {
                $process = new Process(array_merge([$binary, $root.'/artisan'], $args), $root);
                $process->setTimeout(45);
                if ($process->run() !== 0) {
                    throw new RuntimeException('SiteOS post-update cache verification failed.');
                }
            }
        };
    }

    private function phpBinary(): string
    {
        return (string) (config('updates.php_binary') ?: (PHP_SAPI === 'cli' ? PHP_BINARY : dirname(PHP_BINARY).'/php'));
    }

    private function download(string $url, string $path, string $expectedSha256): void
    {
        $maximum = min(220, max(1, (int) config('updates.max_archive_mb', 100))) * 1024 * 1024;

        for ($hop = 0; $hop < 4; $hop++) {
            $response = Http::withoutRedirecting()
                ->timeout(min(300, max(30, (int) config('updates.download_timeout', 180))))
                ->replaceHeaders(['Accept' => 'application/octet-stream'])
                ->withOptions([
                    'sink' => $path,
                    'progress' => static function ($total, $downloaded) use ($maximum): void {
                        if ($total > $maximum || $downloaded > $maximum) {
                            throw new RuntimeException('SiteOS update download exceeds size limit.');
                        }
                    },
                ])->get($url)->throw();

            if (! $response->redirect()) {
                if (! is_file($path) || filesize($path) > $maximum) {
                    throw new RuntimeException('Downloaded SiteOS archive is invalid.');
                }
                if (! hash_equals($expectedSha256, (string) hash_file('sha256', $path))) {
                    throw new RuntimeException('SiteOS update archive checksum mismatch — download may have been tampered.');
                }
                chmod($path, 0600);

                return;
            }

            $url = (string) $response->header('Location');
            if (! in_array(strtolower((string) parse_url($url, PHP_URL_HOST)), [
                'release-assets.githubusercontent.com',
                'objects.githubusercontent.com',
                'siteos-releases.nexvary.com',
            ], true)) {
                throw new RuntimeException('SiteOS download redirect targets an unexpected host.');
            }
        }
        throw new RuntimeException('Too many download redirects.');
    }
}
