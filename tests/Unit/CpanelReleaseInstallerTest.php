<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\CpanelReleaseInstaller;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZipArchive;

final class CpanelReleaseInstallerTest extends TestCase
{
    private string $root;

    private string $app;

    private string $web;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/nx-update-'.bin2hex(random_bytes(8));
        $this->app = $this->root.'/nexvary_app';
        $this->web = $this->root.'/public_html';
        foreach (['vendor', 'app', 'database', 'bootstrap/cache', 'storage/framework/views', 'storage/app/updates'] as $dir) {
            mkdir($this->app.'/'.$dir, 0755, true);
        }
        mkdir($this->web.'/assets', 0755, true);
        file_put_contents($this->app.'/vendor/autoload.php', 'old vendor');
        file_put_contents($this->app.'/app/Example.php', 'old app');
        file_put_contents($this->app.'/.env', 'PRIVATE');
        file_put_contents($this->app.'/database/database.sqlite', 'DATABASE');
        file_put_contents($this->web.'/index.php', 'FRONTCONTROLLER');
        file_put_contents($this->web.'/assets/hero.jpg', 'old hero');
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->root);
    }

    private function installer(?\Closure $health = null): CpanelReleaseInstaller
    {
        return new CpanelReleaseInstaller($this->app, $this->web, $this->app.'/storage/app/updates', $health ?? static function (): void {});
    }

    private function package(array $extra = [], array $manifestOverrides = []): array
    {
        $files = array_merge([
            'nexvary_app/vendor/autoload.php' => 'new vendor',
            'nexvary_app/app/Example.php' => 'new app',
            'nexvary_app/app/Added.php' => 'added',
            'public_html/assets/hero.jpg' => 'new hero',
        ], $extra);
        $manifest = array_merge([
            'format' => CpanelReleaseInstaller::FORMAT, 'project' => 'nexvary/NEXVARY-Web-Platform',
            'version' => '1.0.1', 'commit' => str_repeat('a', 40), 'migrations' => false,
            'entries' => array_map(fn ($data) => hash('sha256', $data), $files),
        ], $manifestOverrides);
        $path = $this->root.'/package.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('NEXVARY-UPDATE.json', json_encode($manifest));
        foreach ($files as $name => $data) {
            $zip->addFromString($name, $data);
        }
        $zip->close();

        return [$path, ['available_version' => '1.0.1', 'commit' => str_repeat('a', 40), 'sha256' => hash_file('sha256', $path)]];
    }

    public function test_split_root_install_and_manual_rollback_preserve_private_inputs(): void
    {
        $calls = 0;
        $installer = $this->installer(function () use (&$calls): void {
            $calls++;
        });
        $result = $installer->install(...$this->package());
        self::assertSame('1.0.1', $result['installed_version']);
        self::assertSame('new vendor', file_get_contents($this->app.'/vendor/autoload.php'));
        self::assertSame('new app', file_get_contents($this->app.'/app/Example.php'));
        self::assertSame('new hero', file_get_contents($this->web.'/assets/hero.jpg'));
        self::assertSame('PRIVATE', file_get_contents($this->app.'/.env'));
        self::assertSame('DATABASE', file_get_contents($this->app.'/database/database.sqlite'));
        self::assertSame('FRONTCONTROLLER', file_get_contents($this->web.'/index.php'));
        self::assertFileDoesNotExist($this->app.'/storage/framework/down');
        self::assertTrue($installer->rollback()['rolled_back']);
        self::assertSame('old vendor', file_get_contents($this->app.'/vendor/autoload.php'));
        self::assertSame('old app', file_get_contents($this->app.'/app/Example.php'));
        self::assertSame('old hero', file_get_contents($this->web.'/assets/hero.jpg'));
        self::assertFileDoesNotExist($this->app.'/app/Added.php');
        self::assertSame(2, $calls);
        self::assertSame([], $installer->latest());
    }

    public function test_independent_profile_updates_and_rolls_back_without_company_marker_or_data_changes(): void
    {
        $files = ['site_app/vendor/autoload.php' => 'new vendor', 'site_app/app/Example.php' => 'commercial app', 'site_app/app/NewCommercial.php' => 'new file'];
        $manifest = ['format' => 'corporate-white-label-v1', 'project' => 'corporate-white-label', 'version' => '0.2.1', 'commit' => str_repeat('b', 40), 'migrations' => false, 'entries' => array_map(fn ($value) => hash('sha256', $value), $files)];
        $path = $this->root.'/commercial.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        $zip->addFromString('PLATFORM-UPDATE.json', json_encode($manifest));
        foreach ($files as $name => $data) {
            $zip->addFromString($name, $data);
        }
        $zip->close();
        $installer = new CpanelReleaseInstaller($this->app, $this->web, $this->app.'/storage/app/commercial', static function (): void {}, 'site_app', 'corporate-white-label', 'corporate-white-label-v1', 'PLATFORM-UPDATE.json', 'PLATFORM-RELEASE.json');
        $installer->install($path, ['available_version' => '0.2.1', 'commit' => str_repeat('b', 40), 'sha256' => hash_file('sha256', $path)]);
        self::assertSame('commercial app', file_get_contents($this->app.'/app/Example.php'));
        self::assertFileExists($this->app.'/PLATFORM-RELEASE.json');
        self::assertFileDoesNotExist($this->app.'/NEXVARY-RELEASE.json');
        self::assertSame('PRIVATE', file_get_contents($this->app.'/.env'));
        self::assertSame('DATABASE', file_get_contents($this->app.'/database/database.sqlite'));
        $installer->rollback();
        self::assertSame('old app', file_get_contents($this->app.'/app/Example.php'));
        self::assertFileDoesNotExist($this->app.'/app/NewCommercial.php');
    }

    public function test_failed_health_check_restores_previous_files(): void
    {
        $calls = 0;
        $installer = $this->installer(function () use (&$calls): void {
            if (++$calls === 1) {
                throw new RuntimeException('new release is broken');
            }
        });
        try {
            $installer->install(...$this->package());
            self::fail('Expected failed install');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('previous version was restored', $e->getMessage());
        }
        self::assertSame('old vendor', file_get_contents($this->app.'/vendor/autoload.php'));
        self::assertSame('old hero', file_get_contents($this->web.'/assets/hero.jpg'));
        self::assertFileDoesNotExist($this->app.'/storage/framework/down');
        self::assertSame(2, $calls);
    }

    public static function forbiddenPaths(): array
    {
        return array_map(fn ($path) => [$path], [
            'nexvary_app/.env', 'nexvary_app/database/database.sqlite', 'nexvary_app/storage/app/private.txt',
            'public_html/index.php', 'public_html/uploads/file.jpg', 'nexvary_app/app/../../outside.php',
            'nexvary_app/bootstrap/cache/config.php', 'nexvary_app/app/./Example.php',
        ]);
    }

    #[DataProvider('forbiddenPaths')]
    public function test_forbidden_payload_is_rejected_before_modifying_live_files(string $path): void
    {
        try {
            $this->installer()->install(...$this->package([$path => 'evil']));
            self::fail('Unsafe path accepted');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('unsafe update path', $e->getMessage());
        }
        self::assertSame('old app', file_get_contents($this->app.'/app/Example.php'));
        self::assertFileDoesNotExist($this->app.'/storage/framework/down');
    }

    public function test_bad_archive_checksum_is_rejected(): void
    {
        [$zip, $release] = $this->package();
        $release['sha256'] = str_repeat('0', 64);
        $this->expectExceptionMessage('Archive checksum mismatch');
        $this->installer()->install($zip, $release);
    }

    public function test_bad_entry_hash_is_rejected(): void
    {
        $this->expectExceptionMessage('Payload hash mismatch');
        $this->installer()->install(...$this->package([], ['entries' => ['nexvary_app/vendor/autoload.php' => str_repeat('0', 64)]]));
    }

    public function test_migration_release_is_not_silently_applied(): void
    {
        $this->expectExceptionMessage('Incompatible release manifest');
        $this->installer()->install(...$this->package([], ['migrations' => true]));
    }

    public function test_symlink_target_is_rejected(): void
    {
        unlink($this->web.'/assets/hero.jpg');
        symlink($this->app.'/.env', $this->web.'/assets/hero.jpg');
        $this->expectExceptionMessage('Symlink target refused');
        $this->installer()->install(...$this->package());
    }

    public function test_lock_rejects_concurrent_install(): void
    {
        $handle = fopen($this->app.'/storage/app/updates/install.lock', 'c');
        flock($handle, LOCK_EX);
        try {
            $this->expectExceptionMessage('Another update or rollback is running');
            $this->installer()->install(...$this->package());
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function test_existing_maintenance_is_preserved(): void
    {
        file_put_contents($this->app.'/storage/framework/down', '{}');
        $this->expectExceptionMessage('existing maintenance session');
        $this->installer()->install(...$this->package());
    }
}
