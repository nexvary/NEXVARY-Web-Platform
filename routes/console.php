<?php

declare(strict_types=1);

use App\Support\BackupAlert;
use App\Support\ReleaseUpdater;
use App\Support\StorageHealthMonitor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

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

foreach (['list', 'verify', 'cleanup', 'discover'] as $operation) {
    Artisan::command("nexvary:backup-{$operation} {--dry-run}", function () use ($operation) {
        $result = $operation === 'discover'
            ? StorageHealthMonitor::discover(storage_path('app/updates'))
            : app(ReleaseUpdater::class)->installer()->backups(
                $operation === 'cleanup' && $this->option('dry-run') ? 'preview' : $operation
            );
        $this->line(json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
    });
}

Artisan::command('nexvary:storage-health', function () {
    $limits = StorageHealthMonitor::account(config('updates.backups'), config('updates.uapi'));
    $health = StorageHealthMonitor::measure(storage_path('app/updates'), $limits);
    Cache::put('backup.health', $health, now()->addDays(3));
    if (! in_array($health['level'], ['normal', 'unknown'], true)) {
        BackupAlert::sendOnce('storage-'.$health['level']);
    }
    $this->line(json_encode($health, JSON_THROW_ON_ERROR));
});

Schedule::command('nexvary:storage-health')->hourly()->withoutOverlapping(55)
    ->onFailure(static fn () => BackupAlert::sendOnce('storage-health-failed'));
Schedule::command('nexvary:backup-verify')->dailyAt('01:15')->withoutOverlapping(60)
    ->onFailure(static fn () => BackupAlert::sendOnce('backup-verify-failed'));
Schedule::command('nexvary:backup-cleanup')->dailyAt('03:15')->withoutOverlapping(60)
    ->onFailure(static fn () => BackupAlert::sendOnce('backup-cleanup-failed'));

require __DIR__.'/backup-console.php';
