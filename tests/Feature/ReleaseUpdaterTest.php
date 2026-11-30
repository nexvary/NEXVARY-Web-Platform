<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\CpanelReleaseInstaller;
use App\Support\ReleaseUpdater;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

final class ReleaseUpdaterTest extends TestCase
{
    private function manifest(): array
    {
        return [
            'format' => CpanelReleaseInstaller::FORMAT, 'project' => 'nexvary/NEXVARY-Web-Platform',
            'version' => '99.0.0', 'commit' => str_repeat('a', 40), 'sha256' => str_repeat('b', 64),
            'download_url' => 'https://api.github.com/repos/nexvary/NEXVARY-Web-Platform/releases/assets/123',
        ];
    }

    public function test_manifest_uses_github_raw_json_and_fixed_project(): void
    {
        Http::preventStrayRequests();
        Http::fake(['api.github.com/*' => Http::response($this->manifest())]);
        $result = (new ReleaseUpdater)->check();
        self::assertTrue($result['update_available']);
        Http::assertSent(fn ($request) => $request->hasHeader('Accept', 'application/vnd.github.raw+json'));
    }

    public function test_foreign_manifest_host_is_rejected_before_network_access(): void
    {
        Http::fake();
        config(['updates.manifest_url' => 'https://example.org/update.json']);
        try {
            (new ReleaseUpdater)->check();
            self::fail('Foreign source accepted');
        } catch (RuntimeException) {
            Http::assertNothingSent();
        }
    }

    public function test_foreign_asset_is_rejected(): void
    {
        Http::fake(['api.github.com/*' => Http::response(array_replace($this->manifest(), ['download_url' => 'https://api.github.com/repos/other/repo/releases/assets/123']))]);
        $this->expectExceptionMessage('outside the configured project');
        (new ReleaseUpdater)->check();
    }

    public function test_legacy_flat_release_is_rejected(): void
    {
        $manifest = $this->manifest();
        unset($manifest['format']);
        Http::fake(['api.github.com/*' => Http::response($manifest)]);
        $this->expectExceptionMessage('no compatible verified v2 release');
        (new ReleaseUpdater)->check();
    }

    public function test_mail_envelope_is_rejected_on_website_channel(): void
    {
        Http::fake(['api.github.com/*' => Http::response([
            'manifest' => base64_encode('{"edition":"mail-center","format":"nexvary-mail-update-v1"}'),
            'signature' => base64_encode('fixture'),
        ])]);
        $this->expectExceptionMessage('no compatible verified v2 release');
        (new ReleaseUpdater)->check();
    }

    public function test_binary_download_replaces_raw_accept_and_does_not_leak_token_to_cdn(): void
    {
        config(['updates.github_token' => 'test-only-token']);
        $asset = $this->manifest()['download_url'];
        $cdn = 'https://release-assets.githubusercontent.com/test-payload';
        Http::preventStrayRequests();
        Http::fake([
            $asset => Http::response('', 302, ['Location' => $cdn]),
            $cdn => Http::response('zip-test-payload', 200),
        ]);
        $path = sys_get_temp_dir().'/nx-download-test-'.bin2hex(random_bytes(8));
        try {
            (new \ReflectionMethod(ReleaseUpdater::class, 'download'))->invoke(new ReleaseUpdater, $asset, $path);
            self::assertSame('zip-test-payload', file_get_contents($path));
            Http::assertSent(fn ($request) => $request->url() === $asset && $request->header('Accept') === ['application/octet-stream'] && $request->hasHeader('Authorization', 'Bearer test-only-token'));
            Http::assertSent(fn ($request) => $request->url() === $cdn && $request->header('Accept') === ['application/octet-stream'] && ! $request->hasHeader('Authorization'));
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_large_asset_timeout_is_independent_of_manifest_and_applies_after_redirect(): void
    {
        config(['updates.timeout' => 30, 'updates.download_timeout' => 180]);
        $asset = $this->manifest()['download_url'];
        $cdn = 'https://release-assets.githubusercontent.com/test-slow-payload';
        $seen = [];
        Http::preventStrayRequests();
        Http::fake(function ($request, $options) use ($asset, $cdn, &$seen) {
            $seen[$request->url()] = $options['timeout'];
            if ($request->url() === $asset) {
                return Http::response('', 302, ['Location' => $cdn]);
            }
            if ($request->url() === $cdn) {
                return Http::response('verified-test-payload');
            }

            return Http::response($this->manifest());
        });
        (new ReleaseUpdater)->check();
        $path = sys_get_temp_dir().'/nx-timeout-test-'.bin2hex(random_bytes(8));
        try {
            (new \ReflectionMethod(ReleaseUpdater::class, 'download'))->invoke(new ReleaseUpdater, $asset, $path);
            self::assertSame('verified-test-payload', file_get_contents($path));
            self::assertSame(180, $seen[$asset]);
            self::assertSame(180, $seen[$cdn]);
            self::assertSame(30, $seen[config('updates.manifest_url')]);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_asset_transfer_budget_cannot_be_unbounded(): void
    {
        config(['updates.download_timeout' => 0]);
        $asset = $this->manifest()['download_url'];
        $path = sys_get_temp_dir().'/nx-bound-test-'.bin2hex(random_bytes(8));
        $timeouts = [];
        Http::fake(function ($request, $options) use (&$timeouts) {
            $timeouts[] = $options['timeout'];

            return Http::response('payload');
        });
        try {
            $method = new \ReflectionMethod(ReleaseUpdater::class, 'download');
            $method->invoke(new ReleaseUpdater, $asset, $path);
            config(['updates.download_timeout' => 99999]);
            $method->invoke(new ReleaseUpdater, $asset, $path);
            self::assertSame([30, 300], $timeouts);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
