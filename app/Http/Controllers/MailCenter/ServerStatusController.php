<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Release\ReleaseControl;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

final class ServerStatusController
{
    public function __invoke(): Response
    {
        $root = config('mail-center.release_root');
        $control = $root ? new ReleaseControl($root) : null;
        $state = $control?->state() ?? [];
        $host = $root ? ReleaseControl::read($root.'/metrics/host.json') : [];
        $collected = $host['captured_at'] ?? null;
        if (! is_int($collected) || abs(time() - $collected) > 180) {
            $host = [];
        }

        $marker = storage_path('framework/scheduler-heartbeat');
        $heartbeat = is_file($marker) ? filemtime($marker) : null;
        try {
            $sqlite = DB::connection()->getDriverName() === 'sqlite' && (int) DB::selectOne('SELECT 1 AS ready')->ready === 1;
        } catch (Throwable) {
            $sqlite = false;
        }

        return Inertia::render('admin/settings', [
            'server' => [
                'host' => array_intersect_key($host, array_flip([
                    'captured_at', 'cpu_percent', 'ram_percent', 'disk_percent', 'uptime_seconds',
                    'nginx', 'scheduler', 'ssl_expires', 'renewal',
                ])),
                'runtime' => PHP_SAPI,
                'php' => PHP_VERSION,
                'sqlite' => $sqlite,
                'version' => $control?->current()['version'] ?? config('updates.current_version'),
                'scheduler_at' => $heartbeat ? gmdate(DATE_ATOM, $heartbeat) : null,
                'scheduler_recent' => $heartbeat && time() - $heartbeat <= 180,
                'backup_at' => $state['backup_at'] ?? null,
                'last_operation' => $state['history'][0] ?? null,
            ],
        ]);
    }
}
