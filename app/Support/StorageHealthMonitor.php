<?php

declare(strict_types=1);

namespace App\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Symfony\Component\Process\Process;

final class StorageHealthMonitor
{
    public static function account(array $limits, ?string $binary): array
    {
        if (! $binary || ! is_executable($binary) || realpath($binary) !== $binary) {
            return $limits;
        }
        try {
            $process = new Process([$binary, '--output=json', 'StatsBar', 'get_stats', 'display=fileusage|diskusage']);
            $process->setTimeout(6);
            $process->mustRun();

            return self::parseAccount($limits, $process->getOutput());
        } catch (\Throwable) {
            return $limits;
        }
    }

    public static function parseAccount(array $limits, string $output): array
    {
        $report = json_decode($output, true);
        $result = $report['result'] ?? $report;
        if (($result['status'] ?? null) !== 1 || ! is_array($result['data'] ?? null)) {
            return $limits;
        }
        foreach ($result['data'] as $stat) {
            $count = (string) ($stat['count'] ?? '');
            if (($stat['id'] ?? '') === 'fileusage' && preg_match('/^[0-9]+$/D', $count)) {
                $limits['used'] = (int) $count;
                $limits['source'] = 'cPanel';
            }
            if (($stat['id'] ?? '') === 'diskusage' && preg_match('/^[0-9]+$/D', $count)
                && in_array($stat['units'] ?? null, ['bytes', 'B'], true)) {
                $limits['disk_bytes'] = (int) $count;
            }
        }

        return $limits;
    }

    public static function alerts(array $limits, array $thresholds): array
    {
        $alerts = [];
        foreach (['inodes' => ['used', 'account'], 'disk' => ['disk_bytes', 'disk_limit']] as $label => [$used, $total]) {
            if (! is_numeric($limits[$used] ?? null) || ! is_numeric($limits[$total] ?? null) || $limits[$total] <= 0) {
                continue;
            }
            foreach (array_reverse($thresholds) as $threshold) {
                if ($threshold * $limits[$total] <= $limits[$used] * 100) {
                    $alerts[] = $label.'-'.$threshold;
                    break;
                }
            }
        }

        return $alerts;
    }

    public static function measure(string $root, array $limits): array
    {
        if (realpath($root) !== $root) {
            throw new RuntimeException('Noncanonical storage root');
        }
        $bytes = $inodes = $temporary = $archives = $files = $directories = 0;
        $tree = new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS);
        foreach (new RecursiveIteratorIterator($tree, RecursiveIteratorIterator::SELF_FIRST) as $item) {
            $inodes++;
            if (! $item->isLink()) {
                $files += (int) $item->isFile();
                $directories += (int) $item->isDir();
            }
            if ($item->isLink() || ! $item->isFile()) {
                continue;
            }
            $name = substr($item->getPathname(), strlen($root) + 1);
            $size = $item->getSize();
            $bytes += $size;
            if (preg_match('~^(stage-|download-|input-|trial-)|/stage/|\.part$~', $name)) {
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
            'time' => gmdate('c'), 'source' => basename($root).'-directory', 'files' => $files, 'directories' => $directories, 'inodes' => $inodes,
            'bytes' => $bytes, 'temporary' => $temporary, 'vault' => $archives,
            'accountInodes' => $used, 'accountSource' => $limits['source'] ?? ($used === null ? null : 'manual'), 'level' => $level, 'limits' => $limits,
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
