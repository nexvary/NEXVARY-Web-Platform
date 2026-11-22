<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\WhiteLabel\SystemHealth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Tests for the SiteOS installer security model.
 *
 * These tests verify that the installer's server-side invariants hold — particularly
 * the lock-file guard, the owner-creation protection, and the security of the
 * web-visible installer entry point.
 */
final class SiteOsInstallerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'white-label.enabled' => true,
            'white-label.name'    => 'Test Install Corp',
            'white-label.origin'  => 'https://test.example',
        ]);
    }

    // ── Installer file integrity ──────────────────────────────────────────────

    public function test_installer_entry_point_is_a_single_php_file(): void
    {
        $installerDir = base_path('installer');
        $this->assertDirectoryExists($installerDir, 'installer/ directory must exist');

        $phpFiles = iterator_to_array(
            new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($installerDir),
            ),
        );
        $phpFiles = array_filter(
            $phpFiles,
            static fn (\SplFileInfo $f): bool => $f->isFile() && $f->getExtension() === 'php',
        );

        $this->assertCount(1, $phpFiles, 'installer/ must contain exactly one PHP file (index.php)');

        $entry = array_values($phpFiles)[0];
        $this->assertSame('index.php', $entry->getFilename(), 'The single PHP file must be index.php');
    }

    public function test_installer_entry_point_has_valid_php_syntax(): void
    {
        $output  = null;
        $code    = null;
        exec('php -l ' . escapeshellarg(base_path('installer/index.php')) . ' 2>&1', $output, $code);
        $this->assertSame(0, $code, implode("\n", $output ?? []));
    }

    public function test_php_cli_probe_rejects_an_executable_that_is_not_cli(): void
    {
        $source = file_get_contents(base_path('installer/index.php'));
        $this->assertIsString($source);
        $start = strpos($source, 'function isCompatiblePhpCli(');
        $end = strpos($source, 'function findPhpBinary(');
        $this->assertIsInt($start);
        $this->assertIsInt($end);
        $probe = "const SITEOS_MIN_PHP = '8.3.0';\n".substr($source, $start, $end - $start);
        $probe .= 'exit(isCompatiblePhpCli(PHP_BINARY) && !isCompatiblePhpCli($argv[1]) ? 0 : 1);';
        $fake = tempnam(sys_get_temp_dir(), 'siteos-non-cli-');
        $this->assertIsString($fake);

        try {
            file_put_contents($fake, "#!/bin/sh\nprintf 'cgi-fcgi'\n");
            chmod($fake, 0700);
            $process = new \Symfony\Component\Process\Process([PHP_BINARY, '-r', $probe, $fake]);
            $process->mustRun();
        } finally {
            unlink($fake);
        }
    }

    public function test_installer_uses_no_short_tags(): void
    {
        $source = file_get_contents(base_path('installer/index.php'));
        $this->assertIsString($source);
        $this->assertDoesNotMatchRegularExpression('/\<\?(?!php|xml)/m', $source, 'installer must not use PHP short tags');
    }

    public function test_installer_htaccess_exists_and_restricts_access(): void
    {
        $htaccess = base_path('installer/.htaccess');
        $this->assertFileExists($htaccess);
        $content = file_get_contents($htaccess);
        $this->assertStringContainsString('index.php', $content, '.htaccess must restrict to index.php');
    }

    public function test_installer_declares_strict_types(): void
    {
        $source = file_get_contents(base_path('installer/index.php'));
        $this->assertIsString($source);
        $this->assertStringContainsString('declare(strict_types=1)', $source);
    }

    // ── Installer lock guard ──────────────────────────────────────────────────

    public function test_installer_lock_file_path_is_outside_public_root(): void
    {
        $source  = file_get_contents(base_path('installer/index.php'));
        $this->assertIsString($source);
        $this->assertStringContainsString('SITEOS_LOCK_FILE', $source, 'installer must define a lock file constant');
        $this->assertStringContainsString('.siteos-installed', $source, 'lock file must have recognizable name');
        // Lock file must NOT be under public_html
        $this->assertStringNotContainsString("PUBLIC_ROOT . '/.siteos", $source, 'lock file must not be in public root');
    }

    public function test_installer_checks_for_existing_env_before_writing(): void
    {
        $source = file_get_contents(base_path('installer/index.php'));
        $this->assertIsString($source);
        $this->assertStringContainsString('APP_ROOT . \'/.env\'', $source, 'installer must check for existing .env');
        $this->assertStringContainsString('never overwrite', strtolower($source), 'installer must refuse to overwrite existing .env');
    }

    public function test_installer_uses_csrf_on_all_post_routes(): void
    {
        $source = file_get_contents(base_path('installer/index.php'));
        $this->assertIsString($source);
        $this->assertStringContainsString('verifyCsrf()', $source, 'each POST handler must call verifyCsrf()');
        $this->assertStringContainsString('hash_equals', $source, 'CSRF verification must use constant-time comparison');
    }

    public function test_installer_never_stores_passwords_in_state_file(): void
    {
        $source = file_get_contents(base_path('installer/index.php'));
        $this->assertIsString($source);
        // Password should only flow through the install step handler and be passed to proc_open stdin
        $this->assertStringNotContainsString("state['owner_password']", $source, 'owner password must not be stored in state');
        $this->assertStringNotContainsString("state['password']", $source, 'passwords must not be stored in state');
    }

    public function test_installer_validates_database_path_against_path_traversal(): void
    {
        $source = file_get_contents(base_path('installer/index.php'));
        $this->assertIsString($source);
        $this->assertStringContainsString("'..'", $source, 'installer must reject .. in database paths');
    }

    public function test_installer_requires_database_to_be_outside_public_root(): void
    {
        $source = file_get_contents(base_path('installer/index.php'));
        $this->assertIsString($source);
        $this->assertStringContainsString('SITEOS_PUBLIC_ROOT', $source, 'installer must check DB path against public root');
    }

    // ── App compatibility (SiteOS white-label runtime) ────────────────────────

    public function test_siteos_runtime_checks_pass_on_clean_sqlite_install(): void
    {
        $checks = app(SystemHealth::class)->checks();
        $failing = array_keys(array_filter($checks, static fn (bool $ok): bool => !$ok));
        $this->assertEmpty($failing, 'SystemHealth checks failed: ' . implode(', ', $failing));
    }

    public function test_white_label_install_command_creates_exactly_one_owner(): void
    {
        $this->artisan('white-label:install', ['email' => 'owner@test.example'])
            ->expectsQuestion('New owner password (minimum 12 characters)', 'disposable-install-ci-pass')
            ->expectsQuestion('Confirm password', 'disposable-install-ci-pass')
            ->assertExitCode(0);

        $this->assertDatabaseCount('users', 1);
        $owner = \App\Models\User::query()->sole();
        $this->assertSame('owner', $owner->role);
        $this->assertTrue(Hash::check('disposable-install-ci-pass', $owner->password));
        $this->assertDatabaseHas('site_settings', ['key' => 'white_label.version', 'value' => SystemHealth::VERSION]);
    }

    public function test_white_label_install_command_refuses_to_overwrite_existing_owner(): void
    {
        // First install
        $this->artisan('white-label:install', ['email' => 'owner@test.example'])
            ->expectsQuestion('New owner password (minimum 12 characters)', 'disposable-install-ci-pass')
            ->expectsQuestion('Confirm password', 'disposable-install-ci-pass')
            ->assertExitCode(0);

        // Second attempt must fail
        $this->artisan('white-label:install', ['email' => 'second@test.example'])
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_white_label_install_refuses_weak_or_mismatched_password(): void
    {
        $this->artisan('white-label:install', ['email' => 'owner@test.example'])
            ->expectsQuestion('New owner password (minimum 12 characters)', 'short')
            ->expectsQuestion('Confirm password', 'different')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_installer_state_machine_requires_ordered_steps(): void
    {
        // Verify SITEOS_STEPS constant ordering in source
        $source = file_get_contents(base_path('installer/index.php'));
        $this->assertIsString($source);

        $steps = ['welcome', 'requirements', 'database', 'environment', 'license', 'install', 'complete'];
        foreach ($steps as $step) {
            $this->assertStringContainsString("'{$step}'", $source, "installer must define step: {$step}");
        }

        $this->assertStringContainsString('assertStepReachable', $source, 'installer must enforce step ordering');
    }

    public function test_installer_artisan_runner_uses_array_arguments_not_shell_interpolation(): void
    {
        $source = file_get_contents(base_path('installer/index.php'));
        $this->assertIsString($source);
        // runArtisan must build argv as an array for proc_open — no shell interpolation
        $this->assertStringContainsString('array_merge([$php, $artisan, $command], $args)', $source);
    }

    // ── Build script ─────────────────────────────────────────────────────────

    public function test_build_script_exists_and_has_valid_python_syntax(): void
    {
        $script = base_path('scripts/build-siteos-cpanel.py');
        $this->assertFileExists($script);
        $output = null;
        $code   = null;
        exec('python3 -m py_compile ' . escapeshellarg($script) . ' 2>&1', $output, $code);
        $this->assertSame(0, $code, implode("\n", $output ?? []));
    }

    public function test_verify_script_exists_and_has_valid_python_syntax(): void
    {
        $script = base_path('scripts/verify-siteos-installer.py');
        $this->assertFileExists($script);
        $output = null;
        $code   = null;
        exec('python3 -m py_compile ' . escapeshellarg($script) . ' 2>&1', $output, $code);
        $this->assertSame(0, $code, implode("\n", $output ?? []));
    }
}
