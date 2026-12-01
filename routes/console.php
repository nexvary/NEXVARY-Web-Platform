<?php

declare(strict_types=1);

use App\MailCenter\Confidential\ConfidentialRetention;
use App\MailCenter\Database\MailSchema;
use App\MailCenter\Delivery\DispatchOutbox;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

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

Artisan::command('mail-center:dispatch', function (DispatchOutbox $worker): void {
    $worker();
})->purpose('Dispatch owner-authorized Mail Center messages');

if (config('nexvary.edition') === 'mail-center') {
    Artisan::command('mail-center:prune-confidential', function (ConfidentialRetention $retention): void {
        $this->info('Purged '.$retention->prune().' closed confidential message(s).');
    })->purpose('Apply the owner-configured confidential retention policy');
    Schedule::call(static fn (): bool => Artisan::call('mail-center:prune-confidential') === 0)
        ->name('mail-center:prune-confidential')->hourly()->withoutOverlapping(15);

    Schedule::call(static fn (): bool => Artisan::call('model:prune') === 0)
        ->name('model:prune')->daily();
    Schedule::call(static fn (): bool => Artisan::call('mail-center:dispatch') === 0)
        ->name('mail-center:dispatch')->everyMinute()->withoutOverlapping(15);

    Artisan::command('mail-center:release-health', function (): int {
        $migrator = app('migrator');
        $required = array_keys($migrator->getMigrationFiles([...$migrator->paths(), database_path('migrations')]));
        if (! $migrator->repositoryExists() || array_diff($required, $migrator->getRepository()->getRan())
            || ! MailSchema::ready() || ! is_file(public_path('build/manifest.json'))
            || ! Route::has('admin.mail-center.dashboard')
            || Route::has('admin.content')
            || (config('session.driver') === 'database' && ! Schema::hasTable(config('session.table')))) {
            return 1;
        }

        Cache::get('mail-center-release-health');

        return DB::selectOne('PRAGMA quick_check')->quick_check === 'ok' ? 0 : 1;
    })->purpose('Verify an isolated Mail Center release and SQLite schema');
} else {
    Schedule::command('model:prune')->daily();
    Schedule::command('mail-center:dispatch')->everyMinute()->withoutOverlapping(15);
}
