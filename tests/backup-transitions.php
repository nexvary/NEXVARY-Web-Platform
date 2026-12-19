<?php

declare(strict_types=1);

namespace App\Support;

// Standalone instrumentation. Kill only a forked child after the selected transition.
use PDO;
use RuntimeException;
use ZipArchive;

require __DIR__.'/../app/Support/BackupManager.php';
require __DIR__.'/../app/Support/BackupPolicy.php';
require __DIR__.'/../app/Support/CpanelReleaseInstaller.php';
function hit($point)
{
    if (($GLOBALS['cut'] ?? null) === $point) {
        posix_kill(getmypid(), SIGKILL);
    }
}
function rename($src, $dest)
{
    $ok = \rename($src, $dest);
    if ($ok && isset($GLOBALS['cut'])) {
        if (str_ends_with($dest, '/registry.json')) {
            hit('registry-'.++$GLOBALS['writes']);
        }
        if (str_ends_with($dest, '.zip')) {
            hit('published');
        }
        if (str_ends_with($dest, '/last-backup.json')) {
            hit('pointer');
        }
        if (str_ends_with($dest, '/old-vendor')) {
            hit('move');
        }
        if (str_ends_with($dest, '/app/vendor')) {
            hit('vendor');
        }
        if (str_ends_with($dest, '/web/build/main.js')) {
            hit('web');
        }
        if (str_ends_with($dest, '/app/NEXVARY-RELEASE.json')) {
            hit('version');
        }
    }

    return $ok;
}
function unlink($src)
{
    $ok = \unlink($src);
    if ($ok && str_ends_with($src, 'framework/down')) {
        hit('up');
    }

    return $ok;
}
$root = $argv[1] ?? '';
if (ini_get('zend.assertions') !== '1' || ! function_exists('pcntl_fork') || realpath($root) !== $root || scandir($root) !== ['.', '..']) {
    throw new RuntimeException('Require assertions, pcntl and a private empty directory');
}
foreach (['install' => ['published', 'registry-1', 'move', 'vendor', 'web', 'version', 'health', 'pointer', 'registry-2', 'up'], 'rollback' => ['vendor', 'web', 'health', 'registry-1', 'pointer', 'up']] as $mode => $points) {
    foreach ($points as $point) {
        $base = "$root/$mode-$point";
        foreach (['app/vendor', 'web', 'updates', 'app/storage/framework'] as $d) {
            mkdir("$base/$d", 0700, true);
        }
        file_put_contents("$base/app/vendor/autoload.php", 'initial');
        file_put_contents("$base/web/media", 'original');
        $db = new PDO("sqlite:$base/fixture.sqlite");
        $db->query('CREATE TABLE entries (body TEXT)');
        $db->query("INSERT INTO entries VALUES ('Arabic العربية')");
        $db = null;
        $dbhash = hash_file('sha256', "$base/fixture.sqlite");
        $key = random_bytes(48);
        $installer = new CpanelReleaseInstaller("$base/app", "$base/web", "$base/updates", static fn () => hit('health'), $key);
        for ($i = 1; $i <= 3; $i++) {
            $zip = new ZipArchive;
            $path = "$base/package.zip";
            $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            $entries = [];
            foreach (['nexvary_app/vendor/autoload.php', 'nexvary_app/app/Example.php', 'public_html/build/main.js'] as $name) {
                $zip->addFromString($name, "release-$i");
                $entries[$name] = hash('sha256', "release-$i");
            }
            $zip->addFromString('NEXVARY-UPDATE.json', json_encode(['entries' => $entries, 'migrations' => false, 'format' => CpanelReleaseInstaller::FORMAT, 'project' => 'nexvary/NEXVARY-Web-Platform', 'commit' => 'test', 'version' => "1.0.$i"]));
            $zip->close();
            $release = ['available_version' => "1.0.$i", 'commit' => 'test', 'sha256' => hash_file('sha256', $path)];
            if ($i < 3) {
                $installer->install($path, $release);
            }
        }
        $rows = $installer->backups('list');
        assert(count($rows) === 2);
        $pid = pcntl_fork();
        if (! $pid) {
            $cut = $point;
            $writes = 0;
            $mode === 'install' ? $installer->install($path, $release) : $installer->rollback();
            exit(2);
        }
        assert($pid > 0 && pcntl_waitpid($pid, $status) === $pid);
        clearstatcache();
        assert(pcntl_wifsignaled($status) && pcntl_wtermsig($status) === SIGKILL);
        $vault = new BackupManager("$base/updates/vault-v1", 'main', $key);
        foreach ($rows as $id => $row) {
            assert($vault->rows()[$id]['sha256'] === $row['sha256']);
            $vault->verify($id, "$base/recovered-$id");
        }
        assert(hash_file('sha256', "$base/fixture.sqlite") === $dbhash);
        assert(file_get_contents("$base/web/media") === 'original');
        if (! is_file("$base/app/storage/framework/down")) {
            $v = $installer->version();
            assert($v === ($point === 'up' ? ($mode === 'install' ? '1.0.3' : '1.0.1') : '1.0.2'));
            assert(file_get_contents("$base/web/build/main.js") === 'release-'.substr($v, -1));
            assert($vault->rows()[$installer->latest()['id']]['status'] === 'VERIFIED');
        } else {
            try {
                $installer->install($path, $release);
                throw new \LogicException('unresolved switch accepted');
            } catch (RuntimeException $e) {
                assert(str_contains($e->getMessage(), 'maintenance'));
            }
        }
        echo "$mode $point OK\n";
    }
}
