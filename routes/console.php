<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\WhiteLabel\FileIntegrity;
use App\Services\WhiteLabel\LocalSeoAudit;
use App\Services\WhiteLabel\MigrationFingerprint;
use App\Services\WhiteLabel\MonitoringSettings;
use App\Services\WhiteLabel\ScheduledOperations;
use App\Services\WhiteLabel\SecurityAlerts;
use App\Services\WhiteLabel\SignedCommercialRelease;
use App\Services\WhiteLabel\SiteScanQueue;
use App\Services\WhiteLabel\SystemHealth;
use App\Support\Brand;
use App\Support\CorporateToolsBootstrap;
use App\Support\CpanelReleaseInstaller;
use App\Support\SiteTools;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\Process\Process;

Artisan::command('security:audit-verify', function (): int {
    $key = (string) config('app.key');
    $rows = DB::table('security_audit_events')->orderBy('created_at')->orderBy('id')->get();
    $expectedPrevious = null;

    foreach ($rows as $row) {
        if ($row->previous_hash !== $expectedPrevious) {
            $this->error("Audit chain break before event {$row->id}.");

            return 1;
        }

        $payload = [
            'actor_user_id' => $row->actor_user_id,
            'event' => $row->event,
            'method' => $row->method,
            'route' => $row->route,
            'ip_hash' => $row->ip_hash,
            'user_agent_hash' => $row->user_agent_hash,
            'metadata' => json_decode((string) $row->metadata, true, flags: JSON_THROW_ON_ERROR),
            'previous_hash' => $row->previous_hash,
            'created_at' => Carbon::parse($row->created_at)->toISOString(),
        ];

        $expectedHash = hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), $key);

        if (! hash_equals((string) $row->event_hash, $expectedHash)) {
            $this->error("Audit integrity failure at event {$row->id}.");

            return 1;
        }

        $expectedPrevious = $row->event_hash;
    }

    $this->info('Security audit chain verified: '.$rows->count().' event(s).');

    return 0;
})->purpose('Verify the tamper-evident security audit chain');

Schedule::command('model:prune')->daily();

Artisan::command('white-label:owner {email} {--name=Owner}', function (): int {
    if (! Brand::enabled() || User::query()->where('role', 'owner')->exists()) {
        $this->error('Requires an independent installation with no existing owner.');

        return 1;
    }
    $email = strtolower(trim((string) $this->argument('email')));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::query()->where('email', $email)->exists()) {
        $this->error('Use a valid unused email address.');

        return 1;
    }
    $password = $this->secret('New owner password (minimum 12 characters)');
    if (! is_string($password) || strlen($password) < 12 || $password !== $this->secret('Confirm password')) {
        $this->error('Password confirmation failed.');

        return 1;
    }
    User::query()->create(['name' => (string) $this->option('name'), 'email' => $email, 'password' => Hash::make($password), 'email_verified_at' => now(), 'is_admin' => true, 'role' => 'owner']);
    $this->info('Owner created. Sign in at /'.trim((string) config('fortify.prefix'), '/').'/login');

    return 0;
})->purpose('Create the first owner for a fresh independent installation');

Artisan::command('white-label:seo-audit', function (LocalSeoAudit $auditor): int {
    if (! SiteTools::ready()) {
        $this->error('Site tools must be enabled and database migrations complete.');

        return 1;
    }
    $id = $auditor->run();
    $this->info('Local SEO audit saved: '.$id);

    return 0;
})->purpose('Audit rendered local content without outbound requests');

Artisan::command('white-label:integrity-baseline {release} {--accept}', function (FileIntegrity $integrity): int {
    $release = (string) $this->argument('release');
    if (! SiteTools::ready() || ! $this->option('accept') || ! preg_match('/^[A-Za-z0-9._-]{1,100}$/D', $release)) {
        $this->error('Requires enabled site tools, a release identifier and --accept after verifying trusted source.');

        return 1;
    }
    $integrity->accept($release);
    $this->info('Trusted source baseline accepted for '.$release);

    return 0;
})->purpose('Explicitly trust source hashes after a verified installation or deployment');

Artisan::command('white-label:integrity-check', function (FileIntegrity $integrity): int {
    if (! SiteTools::ready()) {
        $this->error('Site tools must be enabled and database migrations complete.');

        return 1;
    }
    $result = $integrity->compare();
    $this->line(json_encode($result, JSON_THROW_ON_ERROR));

    return $result['status'] === 'unchanged' ? 0 : 1;
})->purpose('Compare source hashes with the last explicitly trusted baseline');

Artisan::command('white-label:access-recover', function (): int {
    if (! SiteTools::ready()) {
        $this->error('Site tools must be enabled and database migrations complete.');

        return 1;
    }
    DB::table('white_label_access_policies')->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]);
    $this->info('All application access policies revoked. Authentication remains required.');

    return 0;
})->purpose('Emergency access-policy recovery from the deployment CLI');

Artisan::command('white-label:maintenance', function (SecurityAlerts $alerts, FileIntegrity $integrity): int {
    if (! SiteTools::ready()) {
        return 0;
    }
    if ($integrity->compare()['status'] === 'review') {
        $alerts->raise('file_integrity_change', 'high', 'installation');
    }
    $sent = $alerts->deliver();
    DB::table('white_label_request_metrics')->where('created_at', '<', now()->subDays(30))->delete();
    DB::table('white_label_security_events')->where('created_at', '<', now()->subDays(90))->delete();
    DB::table('white_label_alerts')->where('created_at', '<', now()->subDays(90))->delete();
    DB::table('white_label_seo_audits')->where('created_at', '<', now()->subDays(90))->delete();
    DB::table('white_label_provider_snapshots')->where('created_at', '<', now()->subDays(90))->delete();
    DB::table('white_label_scheduled_runs')->where('created_at', '<', now()->subDays(90))->whereIn('status', ['completed', 'cancelled', 'failed'])->delete();
    DB::table('white_label_site_scans')->where('created_at', '<', now()->subDays(90))->whereIn('status', ['failed', 'completed'])->delete();
    DB::table('site_settings')->updateOrInsert(['key' => 'white_label.maintenance_at'], ['value' => now()->toIso8601String(), 'created_at' => now(), 'updated_at' => now()]);
    $this->info('Retention applied; alert emails sent: '.$sent);

    return 0;
})->purpose('Bounded alert delivery, integrity review and data retention');

Schedule::command('white-label:maintenance')->everyFiveMinutes()->withoutOverlapping(10);
Schedule::command('white-label:seo-audit')->daily()->withoutOverlapping()->when(fn (): bool => SiteTools::ready() && app(MonitoringSettings::class)->read()['scheduled_seo']);

Artisan::command('white-label:scan-tick', function (SiteScanQueue $queue): int {
    if (SiteTools::ready()) {
        $queue->tick();
        DB::table('site_settings')->updateOrInsert(['key' => 'white_label.scan_worker_at'], ['value' => now()->toIso8601String(), 'created_at' => now(), 'updated_at' => now()]);
    }

    return 0;
})->purpose('Process one bounded authorized network check from the durable scan queue');
Schedule::command('white-label:scan-tick')->everyMinute()->withoutOverlapping(5);

Artisan::command('white-label:preflight', function (SystemHealth $health): int {
    if (! Brand::enabled()) {
        $this->error('Requires an independent installation.');

        return 1;
    }
    $checks = $health->checks();
    foreach ($checks as $name => $passed) {
        $this->line(($passed ? 'PASS ' : 'FAIL ').$name);
    }

    return in_array(false, $checks, true) ? 1 : 0;
})->purpose('Check independent hosting compatibility without displaying configuration values');

Artisan::command('white-label:install {email} {--name=Owner}', function (SystemHealth $health): int {
    if (! Brand::enabled()) {
        $this->error('Requires an independent installation.');

        return 1;
    }
    if (in_array(false, $health->checks(), true)) {
        $this->error('Preflight failed. Run white-label:preflight and correct configuration.');

        return 1;
    }
    $driver = config('database.default');
    $database = config('database.connections.'.$driver.'.database');
    $newSqlite = $driver === 'sqlite' && is_string($database) && $database !== ':memory:' && ! file_exists($database);
    if (! $newSqlite && Schema::hasTable('users') && DB::table('users')->exists()) {
        $this->error('Fresh installations only: existing accounts are never overwritten.');

        return 1;
    }
    $email = strtolower(trim((string) $this->argument('email')));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Valid owner email required.');

        return 1;
    }
    $password = $this->secret('New owner password (minimum 12 characters)');
    $confirm  = $this->secret('Confirm password');
    if (! is_string($password) || strlen($password) < 12 || $password !== $confirm) {
        $this->error('Password confirmation failed.');

        return 1;
    }
    $driver = config('database.default');
    $database = config('database.connections.'.$driver.'.database');
    if ($driver === 'sqlite' && is_string($database) && $database !== ':memory:' && ! file_exists($database)) {
        if (! is_dir(dirname($database)) || ! is_writable(dirname($database))) {
            $this->error('Database directory must exist and be writable.');

            return 1;
        }
        touch($database);
        chmod($database, 0600);
    }
    if ($this->call('migrate', ['--force' => true]) !== 0) {
        return 1;
    }
    User::query()->create(['name' => (string) $this->option('name'), 'email' => $email, 'password' => Hash::make($password), 'email_verified_at' => now(), 'is_admin' => true, 'role' => 'owner']);
    DB::table('site_settings')->updateOrInsert(['key' => 'white_label.version'], ['value' => SystemHealth::VERSION, 'created_at' => now(), 'updated_at' => now()]);
    $this->info('Independent installation complete. Review branding and privacy settings before enabling indexing or analytics.');

    return 0;
})->purpose('Initialize a fresh independent database and first owner with compatibility checks');

Artisan::command('white-label:update-health', function (SystemHealth $health): int {
    if (in_array(false, $health->checks(), true)) {
        return 1;
    }
    DB::select('SELECT 1');
    $brand = Brand::profile();
    $html = view('white-label.page', ['brand' => $brand, 'page' => Brand::page('/', 'en'), 'path' => '/', 'locale' => 'en', 'errors' => new ViewErrorBag])->render();

    return str_contains($html, e($brand['name'])) ? 0 : 1;
})->purpose('Verify updated dependencies, database access and server-rendered public template');

Artisan::command('white-label:update {archive?} {descriptor?} {signature?} {--rollback}', function (SignedCommercialRelease $signatures): int {
    if (! Brand::enabled()) {
        $this->error('Requires independent mode.');

        return 1;
    }
    $health = static function (): void {
        $process = new Process([PHP_BINARY, base_path('artisan'), 'white-label:update-health'], base_path());
        $process->setTimeout(30);
        if ($process->run() !== 0) {
            throw new RuntimeException('Updated application health check failed.');
        }
    };
    $installer = new CpanelReleaseInstaller(base_path(), (string) config('white-label.public_root'), storage_path('app/private/commercial-updates'), $health,
        'site_app', 'corporate-white-label', 'corporate-white-label-v1', 'PLATFORM-UPDATE.json', 'PLATFORM-RELEASE.json', SystemHealth::VERSION);
    if ($this->option('rollback')) {
        $this->line(json_encode($installer->rollback(), JSON_THROW_ON_ERROR));

        return 0;
    }
    $archive = $this->argument('archive');
    $descriptor = $this->argument('descriptor');
    $signature = $this->argument('signature');
    if (! is_string($archive) || ! is_string($descriptor) || ! is_string($signature) || ! is_file($descriptor) || ! is_file($signature)
        || filesize($descriptor) > 8192 || filesize($signature) > 1024) {
        $this->error('Provide archive, publisher-signed descriptor and detached signature files.');

        return 1;
    }
    $release = $signatures->verify($archive, file_get_contents($descriptor), file_get_contents($signature));
    if (! hash_equals($release['migration_fingerprint'], MigrationFingerprint::current())) {
        $this->error('Database migration baseline differs. Use the documented backed-up manual upgrade procedure.');

        return 1;
    }
    $currentVersion = is_file(base_path('PLATFORM-RELEASE.json')) ? $installer->version() : SystemHealth::VERSION;
    if (version_compare($release['available_version'], $currentVersion, '<=')) {
        $this->error('Use a strictly newer release. For recovery use --rollback.');

        return 1;
    }
    $this->line(json_encode($installer->install($archive, $release), JSON_THROW_ON_ERROR));

    return 0;
})->purpose('Apply a signed code-only independent update, or restore the protected previous code backup');

Artisan::command('white-label:scheduled-checks', function (ScheduledOperations $operations): int {
    $queued = $operations->enqueueDaily();
    $operations->tick();
    if (SiteTools::ready()) {
        DB::table('site_settings')->updateOrInsert(['key' => 'white_label.scheduled_worker_at'], ['value' => now()->toIso8601String(), 'created_at' => now(), 'updated_at' => now()]);
    }
    $this->info('Daily tasks newly queued: '.$queued);

    return 0;
})->purpose('Queue consented daily checks once and process one bounded scheduled task');
Schedule::command('white-label:scheduled-checks')->everyMinute()->withoutOverlapping(5);

Artisan::command('site-tools:initialize', function (CorporateToolsBootstrap $bootstrap): int {
    try {
        $result = $bootstrap->initialize();
        $this->line(json_encode($result, JSON_THROW_ON_ERROR));

        return 0;
    } catch (Throwable $failure) {
        $this->error($failure->getMessage());

        return 1;
    }
})->purpose('Back up the corporate database and initialize only the additive site tools module');
