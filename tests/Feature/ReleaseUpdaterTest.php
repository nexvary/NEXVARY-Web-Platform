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
}
