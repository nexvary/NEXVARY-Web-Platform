<?php

declare(strict_types=1);

namespace App\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class StorageHealthMonitor
{
    public static function measure(string $root, array $limits): array
    {
        if (realpath($root) !== $root) {
            throw new RuntimeException('Noncanonical storage root');
        }
        $bytes = $inodes = $temporary = $archives = 0;
        $tree = new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS);
        foreach (new RecursiveIteratorIterator($tree, RecursiveIteratorIterator::SELF_FIRST) as $item) {
            $inodes++;
            if ($item->isLink() || ! $item->isFile()) {
                continue;
            }
            $name = substr($item->getPathname(), strlen($root) + 1);
            $size = $item->getSize();
            $bytes += $size;
            if (preg_match('~^(stage-|download-)|/stage/|\.part$~', $name)) {
                $temporary += $size;
            } elseif (str_starts_with($name, 'vault-v1/')) {
                $archives += $size;
            }
        }
        $used = $limits['used'] ?? null;
        $level = $used === null ? 'unknown' : 'normal';
        foreach (['warning', 'auto', 'critical', 'limit', 'account'] as $threshold) {
            if ($used !== null && $used >= $limits[$threshold]) {
                $level = $threshold;
            }
        }

        return [
            'time' => gmdate('c'), 'source' => 'updates-directory', 'inodes' => $inodes,
            'bytes' => $bytes, 'temporary' => $temporary, 'vault' => $archives,
            'manualAccountInodes' => $used, 'level' => $level, 'limits' => $limits,
        ];
    }

    public static function discover(string $root): array
    {
        if (realpath($root) !== $root) {
            throw new RuntimeException('Noncanonical discovery root');
        }
        $report = [];
        foreach (new FilesystemIterator($root) as $entry) {
            $name = $entry->getFilename();
            $path = $entry->getPathname();
            $report[$name] = match (true) {
                $entry->isLink() => 'unknown',
                in_array($name, [
                    'Nexvary-App-13-updates-20261219-1797691530081.tar.gz',
                    'Nexvary-Me-8-snapshots-20261219-1797691530081.tar.gz',
                    'last-backup.json', 'vault-v1',
                ], true) => 'protected',
                str_starts_with($name, 'stage-'), str_starts_with($name, 'download-') => 'temporary',
                $entry->isDir() && (is_file($path.'/ledger.json') || is_file($path.'/manifest')) => 'protected-unverified',
                str_starts_with($name, 'snapshot-'), (bool) preg_match('/^[a-f0-9]{24}$/D', $name) => 'incomplete',
                default => 'unknown',
            };
        }

        return $report;
    }
}
