<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class BackupParityTest extends TestCase
{
    public function test_shared_engine_matches_the_reviewed_pair(): void
    {
        $root = dirname(__DIR__, 2);
        $lock = __DIR__.'/../backup-shared.json';
        $manifest = json_decode(file_get_contents($lock), true, flags: JSON_THROW_ON_ERROR);
        $peer = getenv('BACKUP_PEER_ROOT');
        if ($peer) {
            self::assertNotSame(realpath($root), realpath($peer));
            self::assertFileEquals($lock, $peer.'/tests/backup-shared.json');
        }
        foreach (['BackupManager', 'BackupPolicy', 'BackupTransfer', 'BackupDatabase', 'FullBackup', 'StorageHealthMonitor'] as $class) {
            $file = 'app/Support/'.$class.'.php';
            self::assertSame($manifest[$file], hash_file('sha256', $root.'/'.$file), $file);
            if ($peer) {
                self::assertFileEquals($root.'/'.$file, $peer.'/'.$file);
            }
        }
    }
}
