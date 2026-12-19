<?php

declare(strict_types=1);

use App\Support\BackupAlert;
use App\Support\FullBackup;
use App\Support\StorageHealthMonitor;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('nexvary:backup {action=create} {id?} {--dry-run}', function () {
    $action = $this->argument('action');
    $manager = new FullBackup;
    if (! in_array($action, ['create', 'close-stage', 'export', 'list', 'preview', 'cleanup', 'restore', 'pin', 'unpin', 'verify', 'resume', 'tick'], true)) {
        return 1;
    }
    if ($this->option('dry-run') && $action !== 'cleanup') {
        return 1;
    }
    try {
        $id = $this->argument('id');
        if ($action === 'list') {
            $result = $manager->rows();
        } elseif ($action === 'cleanup') {
            $result = $manager->run('preview');
            if (! $this->option('dry-run') && $result['ids']) {
                $manager->run('cleanup', null, 0, ['digest' => $result['digest']]);
            }
        } else {
            $result = $manager->run($action, $id);
        }
        $this->line(json_encode($result ?: $manager->state()['job'] ?? [], JSON_THROW_ON_ERROR));

        return 0;
    } catch (Throwable) {
        BackupAlert::sendOnce('backup-'.$action.'-failed');
        $this->error('Review the private recovery journal.');

        return 1;
    }
});

Artisan::command('nexvary:backup-health', function () {
    $manager = new FullBackup;
    $state = $manager->state();
    $limits = StorageHealthMonitor::account(config('backup.account'), config('backup.uapi'));
    $health = StorageHealthMonitor::measure($manager->directory(), $limits);
    $legacy = config('nexvary.personal') ? dirname(base_path()).'/me-backups' : storage_path('app/updates');
    $health['legacy'] = is_dir($legacy) ? StorageHealthMonitor::discover($legacy) : [];
    $thresholds = array_unique([...config('backup.thresholds'), $state['early']]);
    sort($thresholds);
    $health['alerts'] = StorageHealthMonitor::alerts($limits, $thresholds);
    $cacheKey = 'backup.full.health.'.(config('nexvary.personal') ? 'me' : 'main');
    $prior = Cache::get($cacheKey);
    if ($prior && $health['inodes'] > max($prior['inodes'] * 2, $prior['inodes'] + 500)) {
        $health['alerts'][] = 'unexpected-growth';
    }
    if (! $state['heartbeat'] || $state['heartbeat'] < now()->getTimestamp() - 900) {
        $health['alerts'][] = 'scheduler-stale';
    }
    if (count(array_filter($manager->rows(), static fn ($r) => $r['status'] === 'VERIFIED' && $r['eligible'])) < 2) {
        $health['alerts'][] = 'insufficient-recovery-points';
    }
    if ($manager->reviewRequired()) {
        $health['alerts'][] = 'recovery-review-required';
    }
    Cache::put($cacheKey, $health, now()->addHours(25));
    foreach ($health['alerts'] as $event) {
        BackupAlert::sendOnce($event);
    }
    $this->line(json_encode($health, JSON_THROW_ON_ERROR));
});

if (config('backup.key_file')) {
    Schedule::command('nexvary:backup tick')->everyFiveMinutes()->withoutOverlapping(120);
    Schedule::command('nexvary:backup-health')->hourlyAt(12)->withoutOverlapping(60);
    Schedule::command('nexvary:backup cleanup')->dailyAt('04:17')->withoutOverlapping(120);
}
