<?php

use App\Support\BackupManager;
use App\Support\CpanelReleaseInstaller;

foreach (['BackupManager', 'BackupPolicy', 'CpanelReleaseInstaller'] as $class) {
    require __DIR__.'/../app/Support/'.$class.'.php';
}
$base = $argv[1];
foreach (['app/vendor', 'web', 'updates', 'app/storage/framework', 'mail'] as $dir) {
    mkdir("$base/$dir", 0700, true);
}
file_put_contents("$base/mail/control", 'untouched');
file_put_contents("$base/app/vendor/autoload.php", 'initial');
$fail = false;
$installer = new CpanelReleaseInstaller("$base/app", "$base/web", "$base/updates", function () use (&$fail) {
    if ($fail) {
        $fail = false;
        throw new RuntimeException('Probe failed');
    }
}, $key = random_bytes(32));
$measure = static function (string $stage) use ($base) {
    $n = $dirs = $bytes = 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$base/updates", FilesystemIterator::SKIP_DOTS), 1) as $file) {
        $n++;
        $dirs += (int) $file->isDir();
        $bytes += $file->isFile() ? $file->getSize() : 0;
    }
    echo "$stage entries=$n directories=$dirs bytes=$bytes\n";

    return [$n, $dirs, $bytes];
};
$measure('start');
for ($i = 1; $i <= 30; $i++) {
    $zip = new ZipArchive;
    $path = "$base/package.zip";
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $entries = [];
    foreach (['nexvary_app/vendor/autoload.php', 'nexvary_app/app/Example.php', 'public_html/build/main.js'] as $name) {
        $zip->addFromString($name, "release-$i");
        $entries[$name] = hash('sha256', "release-$i");
    }
    $zip->addFromString('NEXVARY-UPDATE.json', json_encode([
        'entries' => $entries, 'migrations' => false, 'format' => CpanelReleaseInstaller::FORMAT,
        'project' => 'nexvary/NEXVARY-Web-Platform', 'commit' => 'test', 'version' => "1.0.$i",
    ]));
    $zip->close();
    $release = ['available_version' => "1.0.$i", 'commit' => 'test', 'sha256' => hash_file('sha256', $path)];
    $result = $installer->install($path, $release);
    assert($result['cleanup'] === 'complete');
    assert(count($installer->backups('list')) === min(2, $i));
    if (in_array($i, [2, 30])) {
        $measure("updates=$i");
    }
}
assert(! glob("$base/updates/stage-*"));
assert(! glob("$base/updates/*/old-vendor"));
$installer->backups('protect', array_key_first($installer->backups('list')));
$rows = $installer->backups('list');
$baseline = $measure('before failures');
for ($attempt = 1; $attempt <= 30; $attempt++) {
    $fail = true;
    try {
        $installer->install($path, $release);
        throw new LogicException('Failure ignored');
    } catch (RuntimeException $error) {
        assert(str_contains($error->getMessage(), 'previous version was restored'));
    }
    clearstatcache();
    assert($installer->backups('list') === $rows);
    assert($measure("failure=$attempt") === $baseline);
    foreach ($rows as $id => $row) {
        assert(hash_file('sha256', "$base/updates/vault-v1/$id.zip") === $row['sha256']);
    }
    assert(file_get_contents("$base/app/vendor/autoload.php") === 'release-30');
}
echo json_encode(array_map(static fn ($row) => $row['sha256'], $rows))."\n";
$rows = $installer->backups('verify');
if (($argv[2] ?? '') === '--interrupt-rollback') {
    if (ini_get('zend.assertions') !== '1' || ! function_exists('pcntl_fork')) {
        throw new LogicException('Require assertions and pcntl');
    }
    $pid = pcntl_fork();
    if ($pid === 0) {
        $rollback = new CpanelReleaseInstaller("$base/app", "$base/web", "$base/updates", static function () {
            posix_kill(getmypid(), SIGKILL);
        }, $key);
        $rollback->rollback();
        exit(2);
    }
    assert($pid > 0 && pcntl_waitpid($pid, $status) === $pid);
    assert(pcntl_wifsignaled($status) && pcntl_wtermsig($status) === SIGKILL);
    clearstatcache();
    assert(is_file("$base/app/storage/framework/down"));
    assert(file_get_contents("$base/app/vendor/autoload.php") === 'release-29');
    $vault = new BackupManager("$base/updates/vault-v1", 'main', $key);
    assert($vault->rows() === $rows);
    foreach ($rows as $id => $row) {
        assert(hash_file('sha256', "$base/updates/vault-v1/$id.zip") === $row['sha256']);
        $vault->verify($id, "$base/recovered-$id");
    }
    echo "Rollback interrupted at health check, maintenance retained and both archives restored\n";
    exit(0);
}
foreach ([29, 28] as $expected) {
    $installer->rollback();
    assert(file_get_contents("$base/app/vendor/autoload.php") === "release-$expected");
    assert(file_get_contents("$base/web/build/main.js") === "release-$expected");
}
$fail = true;
try {
    $installer->install($path, $release);
    throw new LogicException('Failure ignored');
} catch (RuntimeException $e) {
    assert(str_contains($e->getMessage(), 'previous version was restored'));
}
assert(file_get_contents("$base/app/vendor/autoload.php") === 'release-28');
assert(file_get_contents("$base/mail/control") === 'untouched');
echo "rollback 29, 28 and health failure passed\n";

$lock = fopen("$base/updates/install.lock", 'c');
flock($lock, LOCK_EX);
foreach (['verify', 'cleanup'] as $action) {
    try {
        $installer->backups($action);
        throw new LogicException('Concurrent operation allowed');
    } catch (RuntimeException $e) {
        assert(str_contains($e->getMessage(), 'running'));
    }
}
fclose($lock);
$limited = new CpanelReleaseInstaller("$base/app", "$base/web", "$base/updates", static fn () => null, null, ['used' => 184999]);
try {
    $limited->install($path, $release);
    throw new LogicException('Quota guard missed');
} catch (RuntimeException $e) {
    assert(str_contains($e->getMessage(), 'inode'));
}
echo "Lock and quota guards passed\n";

assert(! glob("$base/updates/restore-*"));
assert(! glob("$base/updates/*/rejected-vendor-*"));
assert(! glob("$base/updates/stage-*"));
echo "No registered rollback workspaces remain\n";
$measure('final');

$zip = new ZipArchive;
assert($zip->open($path) === true);
$zip->addFromString('public_html/build/main.js', 'corrupt');
$zip->close();
$release['sha256'] = hash_file('sha256', $path);
$before = $measure('before invalid payloads');
for ($i = 0; $i < 30; $i++) {
    try {
        $installer->install($path, $release);
        throw new LogicException('Invalid payload accepted');
    } catch (RuntimeException $error) {
        assert(str_contains($error->getMessage(), 'Payload hash mismatch'));
    }
}
assert($measure('after invalid payloads') === $before);

// Managed ledgers left between stage removal and workspace retirement.
foreach (['a', 'b'] as $char) {
    $review = "$base/updates/".str_repeat($char, 24);
    mkdir($review, 0700);
    file_put_contents($review.'/ledger.json', '[]');
    file_put_contents($review.'/installed-vendor.json', '[]');
}
$before = $measure('before review hold');
for ($i = 0; $i < 25; $i++) {
    try {
        $installer->install($path, $release);
        throw new LogicException('Review hold ignored');
    } catch (RuntimeException $error) {
        assert($error->getMessage() === 'Recovery storage needs inspection');
    }
}
assert($measure('after review hold') === $before);
