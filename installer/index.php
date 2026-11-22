<?php
declare(strict_types=1);

/**
 * SiteOS One-Click Web Installer — v0.3
 *
 * Place this directory at: public_html/installer/
 * The SiteOS ZIP must be extracted into the cPanel home directory (parent of public_html),
 * so that site_app/ and public_html/ are siblings.
 *
 * Customer flow: https://yourdomain.com/installer/
 * No SSH, Artisan, Composer, or programming knowledge required.
 */

// ══════════════════════════════════════════════════════════════════════════════
// SECTION 1: CONSTANTS & PATH RESOLUTION
// ══════════════════════════════════════════════════════════════════════════════

const SITEOS_VERSION     = '0.3.0';
const SITEOS_MIN_PHP     = '8.3.0';
const SITEOS_STEPS       = ['welcome', 'requirements', 'database', 'environment', 'license', 'install', 'complete'];
const SITEOS_STEP_LABELS = [
    'welcome'      => 'Welcome',
    'requirements' => 'Requirements',
    'database'     => 'Database',
    'environment'  => 'Site Config',
    'license'      => 'License',
    'install'      => 'Install',
    'complete'     => 'Complete',
];
const SITEOS_REQUIRED_EXTS = ['mbstring', 'openssl', 'pdo', 'json', 'tokenizer', 'xml', 'ctype', 'fileinfo', 'sodium', 'curl', 'zip', 'dom'];
const SITEOS_MYSQL_EXTS    = ['pdo_mysql'];
const SITEOS_SQLITE_EXTS   = ['pdo_sqlite'];
const SITEOS_STATE_MAX_AGE = 7200; // 2 hours

// Resolve directory layout:
// /home/username/public_html/installer/index.php  ← this file
// /home/username/public_html/                      ← PUBLIC_ROOT
// /home/username/                                  ← HOME_DIR
// /home/username/site_app/                         ← APP_ROOT
define('SITEOS_INSTALLER_DIR', __DIR__);
define('SITEOS_PUBLIC_ROOT',   dirname(__DIR__));
define('SITEOS_HOME_DIR',      dirname(SITEOS_PUBLIC_ROOT));
define('SITEOS_APP_ROOT',      SITEOS_HOME_DIR . DIRECTORY_SEPARATOR . 'site_app');
define('SITEOS_STORAGE_APP',   SITEOS_APP_ROOT . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app');
define('SITEOS_LOCK_FILE',     SITEOS_STORAGE_APP . DIRECTORY_SEPARATOR . '.siteos-installed');
define('SITEOS_STATE_FILE',    SITEOS_STORAGE_APP . DIRECTORY_SEPARATOR . '.installer-state.json');
define('SITEOS_SESSION_PATH',  SITEOS_APP_ROOT . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'framework' . DIRECTORY_SEPARATOR . 'sessions');

// ══════════════════════════════════════════════════════════════════════════════
// SECTION 2: LOCK CHECK (must be first after path resolution)
// ══════════════════════════════════════════════════════════════════════════════

if (is_file(SITEOS_LOCK_FILE)) {
    http_response_code(410);
    renderLocked();
    exit;
}

// ══════════════════════════════════════════════════════════════════════════════
// SECTION 3: SESSION & CSRF
// ══════════════════════════════════════════════════════════════════════════════

@mkdir(SITEOS_SESSION_PATH, 0755, true);
@mkdir(SITEOS_STORAGE_APP,  0755, true);

ini_set('session.save_handler',    'files');
ini_set('session.save_path',       SITEOS_SESSION_PATH);
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.gc_maxlifetime',  (string) SITEOS_STATE_MAX_AGE);

// Set Secure only over HTTPS to allow HTTP-only dev environments
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.cookie_secure', $isHttps ? '1' : '0');

session_name('siteos_installer');
session_start();

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function csrfToken(): string
{
    return $_SESSION['csrf'];
}

function verifyCsrf(): void
{
    $provided = (string) ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals($_SESSION['csrf'], $provided)) {
        installerError(403, 'Security check failed. Please go back and try again.');
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// SECTION 4: STATE MACHINE
// ══════════════════════════════════════════════════════════════════════════════

function loadState(): array
{
    if (!is_file(SITEOS_STATE_FILE)) {
        return freshState();
    }
    $raw = file_get_contents(SITEOS_STATE_FILE);
    if (!is_string($raw)) {
        return freshState();
    }
    try {
        $state = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (\Throwable) {
        return freshState();
    }
    if (!is_array($state) || (time() - (int)($state['created_at'] ?? 0)) > SITEOS_STATE_MAX_AGE) {
        return freshState();
    }
    return $state;
}

function freshState(): array
{
    return [
        'step'       => 'welcome',
        'completed'  => [],
        'db'         => [],
        'env'        => [],
        'license'    => ['skipped' => false, 'uploaded' => false],
        'created_at' => time(),
    ];
}

function saveState(array $state): void
{
    $tmp = SITEOS_STATE_FILE . '.tmp-' . bin2hex(random_bytes(4));
    if (file_put_contents($tmp, json_encode($state, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)) === false) {
        installerError(500, 'Cannot write installer state. Check that site_app/storage/app/ is writable.');
    }
    chmod($tmp, 0600);
    if (!rename($tmp, SITEOS_STATE_FILE)) {
        @unlink($tmp);
        installerError(500, 'Cannot persist installer state.');
    }
}

function advanceState(array $state, string $completedStep, array $data = []): array
{
    $steps = SITEOS_STEPS;
    $idx   = array_search($completedStep, $steps, true);
    $state['completed'][$completedStep] = true;
    $state['step'] = $steps[min($idx + 1, count($steps) - 1)];
    if ($data) {
        $state = array_merge($state, $data);
    }
    return $state;
}

function assertStepReachable(array $state, string $requestedStep): void
{
    $steps = SITEOS_STEPS;
    $current = array_search($state['step'], $steps, true);
    $requested = array_search($requestedStep, $steps, true);
    // Allow viewing any step already completed or the current pending step
    if ($requested > $current) {
        redirect('?step=' . rawurlencode($state['step']));
    }
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

// ══════════════════════════════════════════════════════════════════════════════
// SECTION 5: REQUIREMENTS CHECKER
// ══════════════════════════════════════════════════════════════════════════════

function checkRequirements(): array
{
    $results = [];

    // PHP version
    $results['php_version'] = [
        'label'  => 'PHP ' . SITEOS_MIN_PHP . '+',
        'pass'   => version_compare(PHP_VERSION, SITEOS_MIN_PHP, '>='),
        'detail' => 'Running: PHP ' . PHP_VERSION,
    ];

    // Required extensions
    foreach (SITEOS_REQUIRED_EXTS as $ext) {
        $results['ext_' . $ext] = [
            'label'  => 'Extension: ' . $ext,
            'pass'   => extension_loaded($ext),
            'detail' => extension_loaded($ext) ? 'Loaded' : 'Missing — contact your hosting provider',
        ];
    }

    // HTTPS
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $results['https'] = [
        'label'  => 'HTTPS connection',
        'pass'   => $https,
        'detail' => $https ? 'Secure connection confirmed' : 'Warning: not using HTTPS — configure SSL before launch',
        'warn'   => !$https, // Not fatal, but important
    ];

    // App root exists
    $appExists = is_dir(SITEOS_APP_ROOT);
    $results['app_root'] = [
        'label'  => 'SiteOS application directory',
        'pass'   => $appExists,
        'detail' => $appExists ? SITEOS_APP_ROOT : 'Not found at ' . SITEOS_APP_ROOT . '. Extract ZIP into home directory.',
    ];

    // Vendor directory
    $vendorExists = is_file(SITEOS_APP_ROOT . '/vendor/autoload.php');
    $results['vendor'] = [
        'label'  => 'Production dependencies (vendor/)',
        'pass'   => $vendorExists,
        'detail' => $vendorExists ? 'Found' : 'Missing — ZIP must include production vendor directory',
    ];

    // Writable directories
    $writables = [
        'storage/framework/sessions' => 'Session storage',
        'storage/framework/views'    => 'View cache',
        'storage/framework/cache/data' => 'Cache storage',
        'storage/logs'               => 'Log storage',
        'bootstrap/cache'            => 'Bootstrap cache',
        'storage/app'                => 'Application storage',
    ];
    foreach ($writables as $dir => $label) {
        $full = SITEOS_APP_ROOT . '/' . $dir;
        @mkdir($full, 0755, true);
        $writable = is_dir($full) && is_writable($full);
        $results['writable_' . str_replace('/', '_', $dir)] = [
            'label'  => 'Writable: ' . $dir,
            'pass'   => $writable,
            'detail' => $writable ? 'OK' : 'Not writable — fix permissions with cPanel File Manager',
        ];
    }

    // Disk space (need at least 64MB free)
    $free = disk_free_space(SITEOS_HOME_DIR);
    if ($free !== false) {
        $freeMb = (int)($free / 1024 / 1024);
        $results['disk_space'] = [
            'label'  => 'Disk space (64 MB minimum)',
            'pass'   => $freeMb >= 64,
            'detail' => $freeMb . ' MB free',
        ];
    }

    // proc_open (needed for running Artisan)
    $procOpen = function_exists('proc_open') && !in_array('proc_open', array_map('trim', explode(',', (string)ini_get('disable_functions'))), true);
    $results['proc_open'] = [
        'label'  => 'PHP proc_open (for running installer)',
        'pass'   => $procOpen,
        'detail' => $procOpen ? 'Available' : 'Disabled — the installer cannot run setup commands; contact hosting support',
    ];

    return $results;
}

function allRequirementsPassed(array $results): bool
{
    foreach ($results as $check) {
        if (!$check['pass'] && !($check['warn'] ?? false)) {
            return false;
        }
    }
    return true;
}

// ══════════════════════════════════════════════════════════════════════════════
// SECTION 6: DATABASE TESTER
// ══════════════════════════════════════════════════════════════════════════════

function testDbConnection(array $dbConfig): array
{
    $type = $dbConfig['type'] ?? 'sqlite';
    if ($type === 'sqlite') {
        return testSqliteDb($dbConfig);
    }
    return testMysqlDb($dbConfig);
}

function testSqliteDb(array $dbConfig): array
{
    if (!extension_loaded('pdo_sqlite')) {
        return ['ok' => false, 'error' => 'pdo_sqlite extension is not loaded'];
    }
    $path = $dbConfig['database'] ?? '';
    if ($path === '') {
        // Use default absolute path
        $path = SITEOS_APP_ROOT . '/database/database.sqlite';
    }
    // Safety: must be absolute and not contain ..
    if (str_contains($path, '..') || !str_starts_with($path, '/')) {
        return ['ok' => false, 'error' => 'Database path must be an absolute path without ..'];
    }
    // Not inside public_html
    if (str_starts_with(realpath(dirname($path)) ?: $path, SITEOS_PUBLIC_ROOT)) {
        return ['ok' => false, 'error' => 'Database must not be inside public_html'];
    }
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if (!is_writable($dir)) {
        return ['ok' => false, 'error' => 'Database directory is not writable: ' . $dir];
    }
    return ['ok' => true, 'path' => $path];
}

function testMysqlDb(array $dbConfig): array
{
    if (!extension_loaded('pdo_mysql')) {
        return ['ok' => false, 'error' => 'pdo_mysql extension is not loaded'];
    }
    $host = trim((string)($dbConfig['host'] ?? 'localhost'));
    $port = (int)($dbConfig['port'] ?? 3306);
    $db   = trim((string)($dbConfig['database'] ?? ''));
    $user = trim((string)($dbConfig['username'] ?? ''));
    $pass = (string)($dbConfig['password'] ?? '');

    if (!$db || !$user) {
        return ['ok' => false, 'error' => 'Database name and username are required'];
    }

    try {
        $pdo = new \PDO(
            "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4",
            $user,
            $pass,
            [
                \PDO::ATTR_TIMEOUT            => 5,
                \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            ]
        );
        $row = $pdo->query('SELECT VERSION() AS v')->fetch();
        return ['ok' => true, 'version' => $row['v'] ?? 'unknown'];
    } catch (\PDOException $e) {
        $msg = preg_replace('/\s+/', ' ', $e->getMessage());
        // Strip any credential fragments from the error message
        $msg = preg_replace('/password[^:]*:\s*\S+/i', 'password: [hidden]', (string)$msg);
        return ['ok' => false, 'error' => 'Connection failed: ' . $msg];
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// SECTION 7: .ENV WRITER
// ══════════════════════════════════════════════════════════════════════════════

function writeEnvFile(array $state): void
{
    $dbConfig  = $state['db'] ?? [];
    $envConfig = $state['env'] ?? [];

    $appName   = trim((string)($envConfig['app_name'] ?? 'My Company'));
    $appUrl    = rtrim(trim((string)($envConfig['app_url'] ?? '')), '/');
    if (!filter_var($appUrl, FILTER_VALIDATE_URL)) {
        installerError(400, 'Invalid APP_URL: ' . htmlspecialchars($appUrl));
    }

    $dbType = $dbConfig['type'] ?? 'sqlite';

    if ($dbType === 'sqlite') {
        $dbPath = $dbConfig['database'] ?? SITEOS_APP_ROOT . '/database/database.sqlite';
        $dbLines = "DB_CONNECTION=sqlite\nDB_DATABASE={$dbPath}";
    } else {
        $dbLines = implode("\n", [
            'DB_CONNECTION=mysql',
            'DB_HOST=' . ($dbConfig['host'] ?? 'localhost'),
            'DB_PORT=' . ($dbConfig['port'] ?? '3306'),
            'DB_DATABASE=' . ($dbConfig['database'] ?? ''),
            'DB_USERNAME=' . ($dbConfig['username'] ?? ''),
            'DB_PASSWORD=' . ($dbConfig['password'] ?? ''),
        ]);
    }

    // Sanitize app name for .env (no unescaped quotes)
    $appNameSafe = str_replace('"', '', $appName);

    $env = <<<ENV
APP_NAME="{$appNameSafe}"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL={$appUrl}
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
LOG_CHANNEL=stack
LOG_LEVEL=warning
{$dbLines}
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_EXPIRE_ON_CLOSE=false
SESSION_ENCRYPT=true
SESSION_COOKIE=siteos_session
SESSION_PATH=/
SESSION_DOMAIN=
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
SESSION_PARTITIONED_COOKIE=false
CACHE_STORE=database
QUEUE_CONNECTION=database
NEXVARY_ADMIN_PREFIX=secure-control
NEXVARY_AUTH_PREFIX=secure-access
NEXVARY_CSP_REPORT_ONLY=false
NEXVARY_SITE_TOOLS=true
WHITE_LABEL_ENABLED=true
WHITE_LABEL_NAME="{$appNameSafe}"
WHITE_LABEL_ORIGIN={$appUrl}
WHITE_LABEL_COUNTRY_PROXIES=
WHITE_LABEL_RELEASE_PUBLIC_KEY=
WHITE_LABEL_LICENSE_PUBLIC_KEY=
WHITE_LABEL_SITEOS_MANIFEST_URL=
WHITE_LABEL_PUBLIC_ROOT=
ENV;

    $envPath = SITEOS_APP_ROOT . '/.env';
    // Never overwrite an existing .env
    if (is_file($envPath)) {
        installerError(409, 'An existing .env file was found. This installer will not overwrite an active installation.');
    }

    if (file_put_contents($envPath, $env) === false) {
        installerError(500, 'Cannot write .env file. Check site_app/ directory permissions.');
    }
    chmod($envPath, 0640);
}

// ══════════════════════════════════════════════════════════════════════════════
// SECTION 8: ARTISAN RUNNER
// ══════════════════════════════════════════════════════════════════════════════

function isCompatiblePhpCli(string $binary): bool
{
    if (!function_exists('proc_open') || !is_executable($binary)) {
        return false;
    }

    $probe = 'echo PHP_SAPI === "cli" && defined("STDIN") && version_compare(PHP_VERSION, '
        .var_export(SITEOS_MIN_PHP, true).', ">=") ? "siteos-php-cli" : "";';
    $process = @proc_open(
        [$binary, '-n', '-r', $probe],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]],
        $pipes
    );
    if (!is_resource($process)) {
        return false;
    }
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);

    return proc_close($process) === 0 && $output === 'siteos-php-cli';
}

function findPhpBinary(): ?string
{
    static $selected = null;

    if ($selected !== null) {
        return $selected;
    }

    $majorMinor = PHP_MAJOR_VERSION.PHP_MINOR_VERSION;
    $candidates = [
        "/opt/cpanel/ea-php{$majorMinor}/root/usr/bin/php",
        "/opt/alt/php{$majorMinor}/usr/bin/php",
        PHP_BINDIR.'/php',
        '/usr/local/bin/php',
        '/usr/bin/php',
        PHP_BINARY,
    ];
    foreach (array_unique($candidates) as $candidate) {
        if (isCompatiblePhpCli($candidate)) {
            return $selected = $candidate;
        }
    }

    return null;
}

function runArtisan(string $command, array $args = [], ?string $stdinInput = null): array
{
    if (!function_exists('proc_open')) {
        return ['ok' => false, 'output' => 'proc_open is not available on this server.'];
    }

    $artisan = SITEOS_APP_ROOT . '/artisan';
    if (!is_file($artisan)) {
        return ['ok' => false, 'output' => 'artisan file not found at ' . $artisan];
    }

    $php = findPhpBinary();
    if ($php === null) {
        return ['ok' => false, 'output' => 'Compatible PHP CLI unavailable. Contact hosting support.'];
    }
    $argv  = array_merge([$php, $artisan, $command], $args);
    $pipes = [];
    $proc  = proc_open(
        $argv,
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ],
        $pipes,
        SITEOS_APP_ROOT
    );

    if (!is_resource($proc)) {
        return ['ok' => false, 'output' => 'Failed to start process for: ' . $command];
    }

    if ($stdinInput !== null) {
        fwrite($pipes[0], $stdinInput);
    }
    fclose($pipes[0]);

    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    $exitCode = proc_close($proc);
    $output   = trim(($stdout ?: '') . ($stderr ? "\nSTDERR: {$stderr}" : ''));

    return ['ok' => $exitCode === 0, 'output' => $output, 'exit_code' => $exitCode];
}

// ══════════════════════════════════════════════════════════════════════════════
// SECTION 9: INSTALLATION EXECUTOR
// ══════════════════════════════════════════════════════════════════════════════

function executeInstallation(array $state, string $ownerEmail, string $ownerPassword): array
{
    $log = [];

    if (findPhpBinary() === null) {
        return ['ok' => false, 'log' => [], 'error' => 'Compatible PHP CLI unavailable. Contact hosting support.'];
    }

    // 1. Write .env
    writeEnvFile($state);
    $log[] = ['step' => 'Write .env', 'ok' => true, 'output' => 'Created'];

    // 2. Create SQLite DB file if needed
    $dbConfig = $state['db'] ?? [];
    if (($dbConfig['type'] ?? 'sqlite') === 'sqlite') {
        $dbPath = $dbConfig['database'] ?? SITEOS_APP_ROOT . '/database/database.sqlite';
        if (!is_file($dbPath)) {
            @mkdir(dirname($dbPath), 0755, true);
            touch($dbPath);
            chmod($dbPath, 0600);
        }
        $log[] = ['step' => 'SQLite database file', 'ok' => true, 'output' => $dbPath];
    }

    // 3. Generate application key
    $keyResult = runArtisan('key:generate', ['--force']);
    $log[] = ['step' => 'php artisan key:generate', 'ok' => $keyResult['ok'], 'output' => $keyResult['output']];
    if (!$keyResult['ok']) {
        return ['ok' => false, 'log' => $log, 'error' => 'Key generation failed: ' . $keyResult['output']];
    }

    // 4. Run migrations
    $migrateResult = runArtisan('migrate', ['--force']);
    $log[] = ['step' => 'php artisan migrate', 'ok' => $migrateResult['ok'], 'output' => $migrateResult['output']];
    if (!$migrateResult['ok']) {
        return ['ok' => false, 'log' => $log, 'error' => 'Database migration failed: ' . $migrateResult['output']];
    }

    // 5. Install owner account via white-label:install
    // Password is passed via stdin (two lines: password + confirm)
    $ownerName = trim((string)($state['env']['owner_name'] ?? 'Owner'));
    $stdinInput = $ownerPassword . "\n" . $ownerPassword . "\n";
    $installResult = runArtisan(
        'white-label:install',
        [$ownerEmail, '--name=' . $ownerName],
        $stdinInput
    );
    $log[] = ['step' => 'php artisan white-label:install', 'ok' => $installResult['ok'], 'output' => $installResult['output']];
    if (!$installResult['ok']) {
        return ['ok' => false, 'log' => $log, 'error' => 'Owner account creation failed: ' . $installResult['output']];
    }

    // 6. Optimize caches
    $optimizeResult = runArtisan('optimize');
    $log[] = ['step' => 'php artisan optimize', 'ok' => $optimizeResult['ok'], 'output' => $optimizeResult['output']];

    // 7. Write lock file
    $lockContent = json_encode([
        'installed_at' => date(DATE_ATOM),
        'domain'       => $state['env']['app_url'] ?? '',
        'version'      => SITEOS_VERSION,
    ], JSON_PRETTY_PRINT);
    if (file_put_contents(SITEOS_LOCK_FILE, $lockContent) === false) {
        return ['ok' => false, 'log' => $log, 'error' => 'Cannot write installation lock file.'];
    }
    chmod(SITEOS_LOCK_FILE, 0600);
    $log[] = ['step' => 'Write lock file', 'ok' => true, 'output' => SITEOS_LOCK_FILE];

    // 8. Remove installer state file
    @unlink(SITEOS_STATE_FILE);

    return ['ok' => true, 'log' => $log];
}

// ══════════════════════════════════════════════════════════════════════════════
// SECTION 10: STEP HANDLERS
// ══════════════════════════════════════════════════════════════════════════════

function handleWelcome(array $state): array
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf();
        $state = advanceState($state, 'welcome');
        saveState($state);
        redirect('?step=requirements');
    }
    return $state;
}

function handleRequirements(array $state): array
{
    $checks  = checkRequirements();
    $allPass = allRequirementsPassed($checks);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf();
        if (!$allPass) {
            return array_merge($state, ['_error' => 'Fix all failing requirements before continuing.', '_checks' => $checks]);
        }
        $state = advanceState($state, 'requirements');
        saveState($state);
        redirect('?step=database');
    }

    return array_merge($state, ['_checks' => $checks, '_all_pass' => $allPass]);
}

function handleDatabase(array $state): array
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf();

        $action = (string)($_POST['action'] ?? 'next');
        $dbType = $_POST['db_type'] ?? 'sqlite';
        $dbConfig = ['type' => $dbType];

        if ($dbType === 'mysql') {
            $dbConfig['host']     = trim((string)($_POST['db_host'] ?? 'localhost'));
            $dbConfig['port']     = (int)($_POST['db_port'] ?? 3306);
            $dbConfig['database'] = trim((string)($_POST['db_database'] ?? ''));
            $dbConfig['username'] = trim((string)($_POST['db_username'] ?? ''));
            $dbConfig['password'] = (string)($_POST['db_password'] ?? '');
        } else {
            $rawPath = trim((string)($_POST['db_path'] ?? ''));
            $dbConfig['database'] = $rawPath !== '' ? $rawPath : SITEOS_APP_ROOT . '/database/database.sqlite';
        }

        $testResult = testDbConnection($dbConfig);

        if ($action === 'test' || !$testResult['ok']) {
            $state['db'] = $dbConfig;
            if (!$testResult['ok']) {
                $state['_error'] = 'Connection test failed: ' . ($testResult['error'] ?? 'Unknown error');
            } else {
                $state['_success'] = 'Connection successful! ' . ($testResult['version'] ?? '');
            }
            return $state;
        }

        // $action === 'next' and test passed
        $state = advanceState($state, 'database', ['db' => $dbConfig]);
        saveState($state);
        redirect('?step=environment');
    }

    // Pre-fill from saved state
    if (empty($state['db'])) {
        $state['db'] = ['type' => 'sqlite', 'database' => SITEOS_APP_ROOT . '/database/database.sqlite'];
    }
    return $state;
}

function handleEnvironment(array $state): array
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf();

        $appName    = trim((string)($_POST['app_name'] ?? ''));
        $appUrl     = rtrim(trim((string)($_POST['app_url'] ?? '')), '/');
        $ownerEmail = strtolower(trim((string)($_POST['owner_email'] ?? '')));
        $ownerName  = trim((string)($_POST['owner_name'] ?? 'Owner'));

        $errors = [];
        if (strlen($appName) < 2 || strlen($appName) > 100) {
            $errors[] = 'Site name must be 2–100 characters.';
        }
        if (!filter_var($appUrl, FILTER_VALIDATE_URL) || !str_starts_with($appUrl, 'http')) {
            $errors[] = 'Site URL must be a valid HTTPS URL (e.g., https://yourdomain.com).';
        }
        if (!filter_var($ownerEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Owner email must be a valid email address.';
        }

        if ($errors) {
            $state['_errors'] = $errors;
            $state['env'] = ['app_name' => $appName, 'app_url' => $appUrl, 'owner_email' => $ownerEmail, 'owner_name' => $ownerName];
            return $state;
        }

        $envConfig = [
            'app_name'    => $appName,
            'app_url'     => $appUrl,
            'owner_email' => $ownerEmail,
            'owner_name'  => $ownerName,
        ];
        $state = advanceState($state, 'environment', ['env' => $envConfig]);
        saveState($state);
        redirect('?step=license');
    }

    // Auto-detect origin from server
    if (empty($state['env']['app_url'])) {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $state['env']['app_url'] = $host ? "https://{$host}" : '';
    }

    return $state;
}

function handleLicense(array $state): array
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf();
        $action = (string)($_POST['action'] ?? 'skip');

        if ($action === 'skip') {
            $state = advanceState($state, 'license', ['license' => ['skipped' => true, 'uploaded' => false]]);
            saveState($state);
            redirect('?step=install');
        }

        // Upload action
        $jsonFile = $_FILES['license_json'] ?? null;
        $sigFile  = $_FILES['license_sig'] ?? null;

        if (!$jsonFile || !$sigFile || $jsonFile['error'] !== UPLOAD_ERR_OK || $sigFile['error'] !== UPLOAD_ERR_OK) {
            $state['_error'] = 'Please upload both license files (nexvary-license.json and nexvary-license.sig).';
            return $state;
        }
        if ($jsonFile['size'] > 8192 || $sigFile['size'] > 2048) {
            $state['_error'] = 'License files are too large.';
            return $state;
        }

        $jsonContent = file_get_contents($jsonFile['tmp_name']);
        if (!is_string($jsonContent)) {
            $state['_error'] = 'Cannot read uploaded license file.';
            return $state;
        }
        try {
            $payload = json_decode($jsonContent, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($payload) || ($payload['product'] ?? '') !== 'nexvary-siteos') {
                $state['_error'] = 'License file is not a valid SiteOS license.';
                return $state;
            }
        } catch (\Throwable) {
            $state['_error'] = 'License JSON is invalid.';
            return $state;
        }

        // Store license files in site_app/storage/app/
        $destJson = SITEOS_STORAGE_APP . '/nexvary-license.json';
        $destSig  = SITEOS_STORAGE_APP . '/nexvary-license.sig';

        if (!move_uploaded_file($jsonFile['tmp_name'], $destJson) ||
            !move_uploaded_file($sigFile['tmp_name'], $destSig)) {
            $state['_error'] = 'Failed to save license files. Check permissions.';
            return $state;
        }
        chmod($destJson, 0640);
        chmod($destSig,  0640);

        $state['_success'] = 'License files uploaded successfully.';
        $state = advanceState($state, 'license', ['license' => ['skipped' => false, 'uploaded' => true]]);
        saveState($state);
        redirect('?step=install');
    }

    return $state;
}

function handleInstall(array $state): array
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf();

        $ownerEmail    = $state['env']['owner_email'] ?? '';
        $ownerPassword = (string)($_POST['owner_password'] ?? '');
        $ownerConfirm  = (string)($_POST['owner_password_confirm'] ?? '');

        // Validate password before writing anything
        $errors = [];
        if (strlen($ownerPassword) < 12) {
            $errors[] = 'Password must be at least 12 characters.';
        }
        if ($ownerPassword !== $ownerConfirm) {
            $errors[] = 'Passwords do not match.';
        }
        if (preg_match('/^\s+$/', $ownerPassword)) {
            $errors[] = 'Password cannot be only whitespace.';
        }

        if ($errors) {
            $state['_errors'] = $errors;
            return $state;
        }

        // Check no existing .env (double guard)
        if (is_file(SITEOS_APP_ROOT . '/.env')) {
            $state['_error'] = 'An existing .env file was found. This installer protects existing installations.';
            return $state;
        }

        // Execute installation
        $result = executeInstallation($state, $ownerEmail, $ownerPassword);

        // Clear password from memory immediately
        $ownerPassword = $ownerConfirm = str_repeat("\0", 64);
        unset($ownerPassword, $ownerConfirm);

        if (!$result['ok']) {
            $state['_error']       = $result['error'] ?? 'Installation failed.';
            $state['_install_log'] = $result['log'] ?? [];
            return $state;
        }

        $state['_install_log'] = $result['log'];
        $state = advanceState($state, 'install');
        saveState($state);
        redirect('?step=complete');
    }

    return $state;
}

function handleComplete(array $state): array
{
    // Write lock file if not already present (idempotent)
    if (!is_file(SITEOS_LOCK_FILE)) {
        file_put_contents(SITEOS_LOCK_FILE, json_encode(['installed_at' => date(DATE_ATOM)]));
    }
    return $state;
}

// ══════════════════════════════════════════════════════════════════════════════
// SECTION 11: MAIN ROUTER
// ══════════════════════════════════════════════════════════════════════════════

function installerError(int $code, string $message): never
{
    http_response_code($code);
    echo renderPage('Error', '<div class="card error-card"><h2>Installation Error</h2><p>' . htmlspecialchars($message) . '</p></div>', 'error', []);
    exit;
}

// Check app root is accessible (before session)
if (!is_dir(SITEOS_APP_ROOT)) {
    installerError(500,
        'The site_app/ directory was not found at: ' . SITEOS_APP_ROOT . '. ' .
        'Please extract the SiteOS ZIP into your home directory (the parent of public_html), not inside public_html.'
    );
}

$state       = loadState();
$requestStep = $_GET['step'] ?? $state['step'];

// Security: normalize and validate step
if (!in_array($requestStep, SITEOS_STEPS, true)) {
    $requestStep = $state['step'];
}

// Enforce ordering (can't skip ahead)
assertStepReachable($state, $requestStep);

// Dispatch step handler
$state = match ($requestStep) {
    'welcome'      => handleWelcome($state),
    'requirements' => handleRequirements($state),
    'database'     => handleDatabase($state),
    'environment'  => handleEnvironment($state),
    'license'      => handleLicense($state),
    'install'      => handleInstall($state),
    'complete'     => handleComplete($state),
    default        => handleWelcome($state),
};

// Render the current step
echo renderPage(
    SITEOS_STEP_LABELS[$requestStep] ?? ucfirst($requestStep),
    renderStep($requestStep, $state),
    $requestStep,
    $state
);

// ══════════════════════════════════════════════════════════════════════════════
// SECTION 12: HTML RENDERER
// ══════════════════════════════════════════════════════════════════════════════

function renderLocked(): void
{
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>SiteOS — Already Installed</title><style>' . installerCss() . '</style></head><body>
<div class="installer-wrap"><div class="installer-header"><div class="brand">SiteOS</div></div>
<div class="card success-card"><div class="check-icon">✓</div>
<h2>SiteOS is already installed</h2>
<p>This installer has been locked after a successful installation. If you need to manage your installation, sign in to your owner dashboard.</p>
<a href="/" class="btn btn-primary" style="margin-top:16px">Go to your site →</a>
</div></div></body></html>';
}

function renderPage(string $title, string $content, string $step, array $state): string
{
    $stepIdx    = array_search($step, SITEOS_STEPS, true);
    $stepIdx    = $stepIdx === false ? 0 : $stepIdx;
    $totalSteps = count(SITEOS_STEPS);
    $progress   = round(($stepIdx / max($totalSteps - 1, 1)) * 100);

    $stepsHtml = '';
    foreach (SITEOS_STEPS as $i => $s) {
        $completed = isset($state['completed'][$s]);
        $current   = $s === $step;
        $class = $completed ? 'step-done' : ($current ? 'step-active' : 'step-pending');
        $stepsHtml .= '<div class="progress-step ' . $class . '">'
            . '<div class="step-num">' . ($completed ? '✓' : ($i + 1)) . '</div>'
            . '<div class="step-name">' . htmlspecialchars(SITEOS_STEP_LABELS[$s] ?? $s) . '</div>'
            . '</div>';
    }

    $css     = installerCss();
    $version = SITEOS_VERSION;

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>SiteOS Installer — {$title}</title>
    <style>{$css}</style>
</head>
<body>
<div class="installer-wrap">
    <div class="installer-header">
        <div class="brand">SiteOS</div>
        <div class="version">Installer v{$version}</div>
    </div>
    <div class="progress-bar-track">
        <div class="progress-bar-fill" style="width:{$progress}%"></div>
    </div>
    <div class="steps-nav">{$stepsHtml}</div>
    <div class="step-content">
        {$content}
    </div>
    <div class="installer-footer">
        SiteOS by Nexvary · <a href="https://nexvary.com" target="_blank" rel="noopener">nexvary.com</a>
    </div>
</div>
</body>
</html>
HTML;
}

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function renderStep(string $step, array $state): string
{
    return match ($step) {
        'welcome'      => renderWelcome($state),
        'requirements' => renderRequirements($state),
        'database'     => renderDatabase($state),
        'environment'  => renderEnvironment($state),
        'license'      => renderLicense($state),
        'install'      => renderInstall($state),
        'complete'     => renderComplete($state),
        default        => renderWelcome($state),
    };
}

function csrfInput(): string
{
    return '<input type="hidden" name="_csrf" value="' . h(csrfToken()) . '">';
}

function renderWelcome(array $state): string
{
    $domain  = h($_SERVER['HTTP_HOST'] ?? 'your-domain.com');
    $appRoot = h(SITEOS_APP_ROOT);
    $csrf    = csrfInput();
    return <<<HTML
<div class="card">
    <div class="card-icon card-icon-blue">🚀</div>
    <h2>Welcome to SiteOS</h2>
    <p>This wizard will guide you through installing SiteOS on your hosting account. The process takes about 3–5 minutes and requires no technical knowledge.</p>

    <div class="prereq-list">
        <h3>Before you continue, make sure:</h3>
        <ul>
            <li>✓ You have extracted the SiteOS ZIP into your home directory (not inside <code>public_html</code>)</li>
            <li>✓ Your domain is pointing to this hosting account</li>
            <li>✓ You have a database (MySQL or SQLite — both are supported)</li>
            <li>✓ Your domain has SSL/HTTPS enabled (required for secure operation)</li>
        </ul>
    </div>

    <div class="info-box">
        <strong>Domain detected:</strong> {$domain}<br>
        <strong>App directory:</strong> <code>{$appRoot}</code>
    </div>

    <form method="post">
        {$csrf}
        <button type="submit" class="btn btn-primary btn-lg">Start Installation →</button>
    </form>
</div>
HTML;
}

function renderRequirements(array $state): string
{
    $checks  = $state['_checks'] ?? checkRequirements();
    $allPass = $state['_all_pass'] ?? allRequirementsPassed($checks);
    $error   = $state['_error'] ?? null;

    $rows = '';
    foreach ($checks as $check) {
        $warn  = $check['warn'] ?? false;
        $icon  = $check['pass'] ? '✓' : ($warn ? '⚠' : '✗');
        $class = $check['pass'] ? 'check-pass' : ($warn ? 'check-warn' : 'check-fail');
        $rows .= '<tr class="' . $class . '">'
            . '<td class="check-icon-cell">' . $icon . '</td>'
            . '<td>' . h($check['label']) . '</td>'
            . '<td class="check-detail">' . h($check['detail']) . '</td>'
            . '</tr>';
    }

    $actionBtn = $allPass
        ? '<button type="submit" class="btn btn-primary">Continue →</button>'
        : '<button type="button" onclick="location.reload()" class="btn btn-secondary">Re-check requirements</button>';

    $errorHtml = $error ? '<div class="alert alert-error">' . h($error) . '</div>' : '';

    $csrf = csrfInput();
    return <<<HTML
<div class="card">
    <div class="card-icon card-icon-blue">🔍</div>
    <h2>System Requirements</h2>
    <p>Checking your server for compatibility with SiteOS...</p>
    {$errorHtml}
    <table class="requirements-table">
        <thead><tr><th></th><th>Requirement</th><th>Status</th></tr></thead>
        <tbody>{$rows}</tbody>
    </table>
    <form method="post" style="margin-top:20px">
        {$csrf}
        {$actionBtn}
    </form>
</div>
HTML;
}

function renderDatabase(array $state): string
{
    $db      = $state['db'] ?? ['type' => 'sqlite'];
    $type    = $db['type'] ?? 'sqlite';
    $error   = $state['_error'] ?? null;
    $success = $state['_success'] ?? null;

    $defaultSqlitePath = SITEOS_APP_ROOT . '/database/database.sqlite';

    $sqliteChecked = $type === 'sqlite' ? 'checked' : '';
    $mysqlChecked  = $type === 'mysql'  ? 'checked' : '';
    $sqliteHide    = $type !== 'sqlite' ? 'style="display:none"' : '';
    $mysqlHide     = $type !== 'mysql'  ? 'style="display:none"' : '';

    $alertHtml = '';
    if ($error) {
        $alertHtml = '<div class="alert alert-error">' . h($error) . '</div>';
    } elseif ($success) {
        $alertHtml = '<div class="alert alert-success">✓ ' . h($success) . '</div>';
    }

    $csrf    = csrfInput();
    $dbHost  = h($db['host']     ?? 'localhost');
    $dbPort  = h((string)($db['port']     ?? '3306'));
    $dbName  = h($db['database'] ?? '');
    $dbUser  = h($db['username'] ?? '');
    return <<<HTML
<div class="card">
    <div class="card-icon card-icon-blue">🗄</div>
    <h2>Database Configuration</h2>
    <p>Choose your database type and enter connection details. Click <strong>Test Connection</strong> first.</p>
    {$alertHtml}
    <form method="post" id="dbForm">
        {$csrf}
        <div class="field-group">
            <label class="radio-label">
                <input type="radio" name="db_type" value="sqlite" {$sqliteChecked} onchange="toggleDb(this.value)"> SQLite (recommended for single-site installs)
            </label>
            <label class="radio-label">
                <input type="radio" name="db_type" value="mysql" {$mysqlChecked} onchange="toggleDb(this.value)"> MySQL / MariaDB
            </label>
        </div>

        <div id="sqlite-fields" {$sqliteHide}>
            <div class="field">
                <label>SQLite Database Path (absolute)</label>
                <input type="text" name="db_path" value="{$defaultSqlitePath}" placeholder="{$defaultSqlitePath}">
                <p class="field-hint">Leave as default unless you need a custom location. Must be outside public_html.</p>
            </div>
        </div>

        <div id="mysql-fields" {$mysqlHide}>
            <div class="field-row">
                <div class="field">
                    <label>Host</label>
                    <input type="text" name="db_host" value="{$dbHost}" placeholder="localhost">
                </div>
                <div class="field field-narrow">
                    <label>Port</label>
                    <input type="number" name="db_port" value="{$dbPort}" placeholder="3306">
                </div>
            </div>
            <div class="field">
                <label>Database Name</label>
                <input type="text" name="db_database" value="{$dbName}" placeholder="my_database">
            </div>
            <div class="field-row">
                <div class="field">
                    <label>Username</label>
                    <input type="text" name="db_username" value="{$dbUser}" autocomplete="off">
                </div>
                <div class="field">
                    <label>Password</label>
                    <input type="password" name="db_password" autocomplete="new-password">
                </div>
            </div>
        </div>

        <div class="btn-row">
            <button type="submit" name="action" value="test" class="btn btn-secondary">Test Connection</button>
            <button type="submit" name="action" value="next" class="btn btn-primary">Save &amp; Continue →</button>
        </div>
    </form>
</div>
<script>
function toggleDb(type) {
    document.getElementById('sqlite-fields').style.display = type === 'sqlite' ? '' : 'none';
    document.getElementById('mysql-fields').style.display  = type === 'mysql'  ? '' : 'none';
}
</script>
HTML;
}

function renderEnvironment(array $state): string
{
    $env     = $state['env'] ?? [];
    $errors  = $state['_errors'] ?? [];
    $domain  = $_SERVER['HTTP_HOST'] ?? 'yourdomain.com';
    $appUrl  = $env['app_url'] ?? "https://{$domain}";
    $appName = $env['app_name'] ?? '';
    $ownerEmail = $env['owner_email'] ?? '';
    $ownerName  = $env['owner_name'] ?? 'Owner';

    $errorsHtml = '';
    foreach ($errors as $e) {
        $errorsHtml .= '<div class="alert alert-error">' . h($e) . '</div>';
    }

    $csrf = csrfInput();
    return <<<HTML
<div class="card">
    <div class="card-icon card-icon-blue">⚙</div>
    <h2>Site Configuration</h2>
    <p>Enter your site details. These can be customized further from the owner dashboard after installation.</p>
    {$errorsHtml}
    <form method="post">
        {$csrf}
        <div class="field">
            <label>Site Name <span class="required">*</span></label>
            <input type="text" name="app_name" value="{$appName}" placeholder="My Company" required maxlength="100">
            <p class="field-hint">Your company or brand name. Shown in the browser tab and site header.</p>
        </div>
        <div class="field">
            <label>Site URL <span class="required">*</span></label>
            <input type="url" name="app_url" value="{$appUrl}" placeholder="https://yourdomain.com" required>
            <p class="field-hint">The full HTTPS URL of your site. Must match your domain exactly.</p>
        </div>
        <div class="field">
            <label>Owner Name</label>
            <input type="text" name="owner_name" value="{$ownerName}" placeholder="Owner" maxlength="120">
            <p class="field-hint">Your display name in the owner dashboard.</p>
        </div>
        <div class="field">
            <label>Owner Email <span class="required">*</span></label>
            <input type="email" name="owner_email" value="{$ownerEmail}" placeholder="admin@yourdomain.com" required>
            <p class="field-hint">You will use this email to sign in to the owner dashboard.</p>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Save &amp; Continue →</button>
        </div>
    </form>
</div>
HTML;
}

function renderLicense(array $state): string
{
    $error   = $state['_error'] ?? null;
    $success = $state['_success'] ?? null;

    $alertHtml = '';
    if ($error) {
        $alertHtml = '<div class="alert alert-error">' . h($error) . '</div>';
    } elseif ($success) {
        $alertHtml = '<div class="alert alert-success">✓ ' . h($success) . '</div>';
    }

    $csrf = csrfInput();
    return <<<HTML
<div class="card">
    <div class="card-icon card-icon-blue">🔑</div>
    <h2>SiteOS License</h2>
    <p>If you have received a commercial SiteOS license from Nexvary, upload it now. Otherwise, you can skip this step and add the license later from the owner dashboard.</p>
    {$alertHtml}

    <form method="post" enctype="multipart/form-data" id="licenseForm">
        {$csrf}
        <div class="license-upload-area" id="uploadArea" style="display:none">
            <div class="field">
                <label>License file (nexvary-license.json)</label>
                <input type="file" name="license_json" accept=".json">
            </div>
            <div class="field">
                <label>Signature file (nexvary-license.sig)</label>
                <input type="file" name="license_sig" accept=".sig,.txt">
            </div>
            <div class="btn-row">
                <button type="submit" name="action" value="upload" class="btn btn-primary">Upload License</button>
                <button type="button" onclick="hideUpload()" class="btn btn-secondary">Cancel</button>
            </div>
        </div>

        <div id="choiceArea">
            <div class="license-options">
                <button type="button" onclick="showUpload()" class="btn btn-secondary">Upload License Files</button>
                <button type="submit" name="action" value="skip" class="btn btn-primary">Skip for now →</button>
            </div>
            <p class="field-hint" style="margin-top:12px">
                You can install your license files later by placing <code>nexvary-license.json</code> and
                <code>nexvary-license.sig</code> in <code>site_app/storage/app/</code> on your server.
            </p>
        </div>
    </form>
</div>
<script>
function showUpload() {
    document.getElementById('uploadArea').style.display = '';
    document.getElementById('choiceArea').style.display = 'none';
}
function hideUpload() {
    document.getElementById('uploadArea').style.display = 'none';
    document.getElementById('choiceArea').style.display = '';
}
</script>
HTML;
}

function renderInstall(array $state): string
{
    $env     = $state['env'] ?? [];
    $errors  = $state['_errors'] ?? [];
    $error   = $state['_error'] ?? null;
    $log     = $state['_install_log'] ?? [];

    $summaryHtml = '<div class="summary-grid">'
        . '<div class="summary-item"><strong>Site</strong><span>' . h($env['app_name'] ?? '') . '</span></div>'
        . '<div class="summary-item"><strong>URL</strong><span>' . h($env['app_url'] ?? '') . '</span></div>'
        . '<div class="summary-item"><strong>DB</strong><span>' . h(ucfirst($state['db']['type'] ?? 'sqlite')) . '</span></div>'
        . '<div class="summary-item"><strong>License</strong><span>' . (($state['license']['uploaded'] ?? false) ? 'Uploaded' : 'Deferred') . '</span></div>'
        . '</div>';

    $errorsHtml = '';
    foreach ($errors as $e) {
        $errorsHtml .= '<div class="alert alert-error">' . h($e) . '</div>';
    }
    if ($error) {
        $errorsHtml .= '<div class="alert alert-error">' . h($error) . '</div>';
    }

    $logHtml = '';
    if ($log) {
        $logHtml = '<div class="install-log">';
        foreach ($log as $entry) {
            $ok = $entry['ok'] ?? false;
            $logHtml .= '<div class="log-entry ' . ($ok ? 'log-ok' : 'log-fail') . '">'
                . '<span class="log-icon">' . ($ok ? '✓' : '✗') . '</span>'
                . '<span class="log-step">' . h($entry['step']) . '</span>'
                . '</div>';
        }
        $logHtml .= '</div>';
    }

    $csrf = csrfInput();
    return <<<HTML
<div class="card">
    <div class="card-icon card-icon-blue">📦</div>
    <h2>Ready to Install</h2>
    <p>Review your settings below, then enter a password for the owner account to complete the installation.</p>
    {$summaryHtml}
    {$errorsHtml}
    {$logHtml}

    <form method="post" id="installForm">
        {$csrf}
        <div class="field">
            <label>Owner Password <span class="required">*</span></label>
            <input type="password" name="owner_password" id="ownerPassword" autocomplete="new-password"
                   minlength="12" required placeholder="Minimum 12 characters">
            <p class="field-hint">At least 12 characters. This cannot be recovered — save it safely now.</p>
        </div>
        <div class="field">
            <label>Confirm Password <span class="required">*</span></label>
            <input type="password" name="owner_password_confirm" autocomplete="new-password"
                   minlength="12" required placeholder="Repeat password">
        </div>
        <div class="warn-box">
            ⚠ <strong>This action cannot be undone.</strong> The installer will write configuration files, run database migrations, and create your owner account. Make sure you have a database backup before proceeding.
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-install" id="installBtn">
                Install SiteOS Now
            </button>
        </div>
    </form>
</div>
<script>
document.getElementById('installForm').addEventListener('submit', function(e) {
    var btn = document.getElementById('installBtn');
    btn.disabled = true;
    btn.textContent = 'Installing… please wait';
    btn.className = 'btn btn-installing';
});
</script>
HTML;
}

function renderComplete(array $state): string
{
    $env        = $state['env'] ?? [];
    $appUrl     = $env['app_url'] ?? '/';
    $adminPath  = rtrim($appUrl, '/') . '/secure-access/login';
    $domainHost = parse_url($appUrl, PHP_URL_HOST) ?? 'your domain';

    return <<<HTML
<div class="card success-card">
    <div class="check-icon">✓</div>
    <h2>Installation Complete!</h2>
    <p>SiteOS has been successfully installed on <strong>{$domainHost}</strong>.</p>

    <div class="next-steps">
        <h3>Next Steps</h3>
        <ol>
            <li>Sign in to your owner dashboard using the email and password you created.</li>
            <li>Update your site name, logo, branding, and page content from <strong>Branding</strong>.</li>
            <li>Review Privacy Policy and Terms before enabling search indexing.</li>
            <li>Configure cPanel cron for scheduled tasks (see OPERATIONS.md in your ZIP).</li>
            <li>If you skipped the license: upload it from <strong>License</strong> in the dashboard.</li>
        </ol>
    </div>

    <div class="cron-box">
        <strong>cPanel Cron Job (once per minute):</strong><br>
        <code>* * * * * /usr/local/bin/php /home/username/site_app/artisan schedule:run >> /home/username/scheduler.log 2>&amp;1</code>
        <p class="field-hint">Replace <code>/home/username</code> with your actual cPanel home path.</p>
    </div>

    <a href="{$adminPath}" class="btn btn-primary btn-lg">Sign In to Dashboard →</a>

    <p class="field-hint" style="margin-top:16px">
        The installer is now locked and no longer accessible. If you need to reinstall, delete
        <code>site_app/storage/app/.siteos-installed</code> and all SiteOS files, then start again.
    </p>
</div>
HTML;
}

// ══════════════════════════════════════════════════════════════════════════════
// SECTION 13: INLINE CSS
// ══════════════════════════════════════════════════════════════════════════════

function installerCss(): string
{
    return '
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{font-size:16px;-webkit-text-size-adjust:100%}
body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:#f0f4f8;color:#1a202c;line-height:1.6;min-height:100vh}
a{color:#2563eb;text-decoration:none}
a:hover{text-decoration:underline}
code{font-family:ui-monospace,"Cascadia Code","Source Code Pro",monospace;background:#e2e8f0;padding:1px 5px;border-radius:3px;font-size:.875em}

.installer-wrap{max-width:720px;margin:0 auto;padding:24px 16px 48px}

.installer-header{display:flex;justify-content:space-between;align-items:center;padding:16px 0 12px}
.brand{font-size:1.5rem;font-weight:800;color:#1a202c;letter-spacing:-.5px}
.version{font-size:.8rem;color:#64748b}

.progress-bar-track{height:4px;background:#e2e8f0;border-radius:2px;overflow:hidden}
.progress-bar-fill{height:100%;background:linear-gradient(90deg,#2563eb,#7c3aed);border-radius:2px;transition:width .4s ease}

.steps-nav{display:flex;justify-content:space-between;padding:12px 0 24px;overflow-x:auto;gap:4px}
.progress-step{display:flex;flex-direction:column;align-items:center;gap:4px;min-width:72px;flex:1}
.step-num{width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;border:2px solid #e2e8f0;transition:all .3s}
.step-name{font-size:.7rem;text-align:center;color:#94a3b8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:72px}
.step-pending .step-num{background:#fff;border-color:#e2e8f0;color:#94a3b8}
.step-active  .step-num{background:#2563eb;border-color:#2563eb;color:#fff}
.step-active  .step-name{color:#2563eb;font-weight:600}
.step-done    .step-num{background:#16a34a;border-color:#16a34a;color:#fff}
.step-done    .step-name{color:#15803d}

.step-content{padding-bottom:40px}

.card{background:#fff;border-radius:12px;border:1px solid #e2e8f0;padding:28px 32px;margin-bottom:16px}
.card-icon{font-size:2rem;margin-bottom:12px}
.card h2{font-size:1.4rem;font-weight:700;margin-bottom:8px;color:#0f172a}
.card>p{color:#475569;margin-bottom:20px}

.info-box{background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;padding:12px 16px;font-size:.875rem;color:#0c4a6e;margin-bottom:20px}
.prereq-list{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px 18px;margin-bottom:20px}
.prereq-list h3{font-size:.875rem;font-weight:600;color:#374151;margin-bottom:8px}
.prereq-list ul{list-style:none;font-size:.875rem;color:#475569}
.prereq-list li{padding:2px 0}

.requirements-table{width:100%;border-collapse:collapse;font-size:.875rem;margin-bottom:16px}
.requirements-table th{text-align:left;padding:8px 10px;border-bottom:2px solid #e2e8f0;font-size:.8rem;text-transform:uppercase;color:#64748b;letter-spacing:.05em}
.requirements-table td{padding:7px 10px;border-bottom:1px solid #f1f5f9}
.check-pass td{color:#15803d}
.check-fail td{color:#dc2626}
.check-warn td{color:#d97706}
.check-icon-cell{width:30px;font-weight:700;font-size:1.1rem}
.check-detail{color:#64748b!important;font-size:.8rem}

.field{margin-bottom:16px}
.field label{display:block;font-size:.875rem;font-weight:600;color:#374151;margin-bottom:5px}
.field input[type=text],.field input[type=url],.field input[type=email],.field input[type=password],.field input[type=number]{width:100%;padding:9px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:.875rem;color:#1a202c;transition:border-color .2s}
.field input:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.1)}
.field-hint{font-size:.78rem;color:#94a3b8;margin-top:4px}
.field-row{display:flex;gap:12px}
.field-narrow{flex:0 0 100px}
.field-group{margin-bottom:16px}
.radio-label{display:flex;align-items:center;gap:8px;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;cursor:pointer;margin-bottom:8px;transition:border-color .2s;font-size:.875rem}
.radio-label:hover{border-color:#93c5fd}
.required{color:#dc2626;font-size:.85em}

.btn{display:inline-flex;align-items:center;justify-content:center;padding:10px 20px;border:none;border-radius:8px;font-size:.875rem;font-weight:600;cursor:pointer;transition:all .2s;text-decoration:none;gap:6px}
.btn-primary{background:#2563eb;color:#fff}.btn-primary:hover{background:#1d4ed8;text-decoration:none}
.btn-secondary{background:#f1f5f9;color:#334155;border:1px solid #e2e8f0}.btn-secondary:hover{background:#e2e8f0}
.btn-install{background:linear-gradient(135deg,#2563eb,#7c3aed);color:#fff;padding:14px 28px;font-size:1rem}.btn-install:hover{opacity:.95}
.btn-installing{background:#9ca3af;color:#fff;cursor:not-allowed;padding:14px 28px;font-size:1rem}
.btn-lg{padding:14px 28px;font-size:1rem}
.btn-row{display:flex;gap:10px;margin-top:20px;flex-wrap:wrap}

.alert{padding:10px 14px;border-radius:8px;font-size:.875rem;margin-bottom:14px}
.alert-error{background:#fef2f2;border:1px solid #fecaca;color:#dc2626}
.alert-success{background:#f0fdf4;border:1px solid #86efac;color:#15803d}

.summary-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px;margin-bottom:16px}
.summary-item{font-size:.875rem}.summary-item strong{display:block;font-size:.75rem;text-transform:uppercase;color:#94a3b8;letter-spacing:.05em}
.summary-item span{color:#374151;font-weight:500}

.warn-box{background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:12px 16px;font-size:.875rem;color:#92400e;margin-bottom:20px}

.install-log{background:#0f172a;border-radius:8px;padding:14px 16px;margin-bottom:16px;max-height:200px;overflow-y:auto}
.log-entry{display:flex;align-items:center;gap:10px;font-size:.8rem;padding:3px 0}
.log-icon{font-size:.9rem;min-width:16px;text-align:center}
.log-ok{color:#34d399}
.log-fail{color:#f87171}
.log-step{color:#94a3b8}

.license-options{display:flex;gap:12px;flex-wrap:wrap;margin-top:8px}
.license-upload-area{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;margin-top:8px}

.success-card{text-align:center;border-color:#86efac}
.check-icon{width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#16a34a,#15803d);color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.8rem;margin:0 auto 16px}
.next-steps{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px 20px;text-align:left;margin:20px 0}
.next-steps h3{font-size:.875rem;font-weight:700;text-transform:uppercase;color:#374151;letter-spacing:.05em;margin-bottom:10px}
.next-steps ol{font-size:.875rem;color:#475569;padding-left:20px}
.next-steps li{margin-bottom:6px}
.cron-box{background:#0f172a;color:#e2e8f0;border-radius:8px;padding:14px 16px;text-align:left;font-size:.8rem;margin:16px 0}
.cron-box code{background:transparent;color:#7dd3fc;padding:0}

.error-card{border-color:#fecaca;text-align:center}
.error-card h2{color:#dc2626}

.installer-footer{text-align:center;font-size:.78rem;color:#94a3b8;padding-top:8px}

@media(max-width:600px){
    .installer-wrap{padding:16px 12px}
    .card{padding:20px 16px}
    .steps-nav{gap:2px}
    .step-name{font-size:.65rem;max-width:56px}
    .field-row{flex-direction:column}
    .field-narrow{flex:1}
    .summary-grid{grid-template-columns:1fr}
    .btn-row{flex-direction:column}
    .btn{width:100%}
}
';
}
