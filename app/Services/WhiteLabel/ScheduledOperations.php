<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Support\Brand;
use App\Support\SiteTools;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class ScheduledOperations
{
    private const CONSENTS = [
        'network' => 'scheduled_network', 'dependencies' => 'scheduled_dependencies',
        'search_console' => 'scheduled_providers', 'pagespeed' => 'scheduled_providers', 'cloudflare' => 'scheduled_providers',
    ];

    public function enqueueDaily(): int
    {
        if (! SiteTools::ready()) {
            return 0;
        }
        $settings = app(MonitoringSettings::class)->read();
        $origin = Brand::profile()['origin'];
        $count = 0;
        foreach (self::CONSENTS as $task => $consent) {
            if (! $settings[$consent] || ! $this->ready($task)) {
                continue;
            }
            $count += DB::table('white_label_scheduled_runs')->insertOrIgnore([
                'task' => $task, 'origin' => $origin, 'scheduled_day' => now()->toDateString(),
                'deduplication_key' => hash('sha256', $origin.'|'.$task.'|'.now()->toDateString()),
                'status' => 'queued', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $count;
    }

    public function tick(): void
    {
        if (! SiteTools::ready()) {
            return;
        }
        DB::table('white_label_scheduled_runs')->where('status', 'running')->where('updated_at', '<', now()->subMinutes(15))
            ->update(['status' => 'failed', 'result_code' => 'worker_interrupted', 'updated_at' => now()]);
        $run = DB::table('white_label_scheduled_runs')->where('status', 'queued')->orderBy('id')->first();
        if (! $run || ! DB::table('white_label_scheduled_runs')->where('id', $run->id)->where('status', 'queued')->update(['status' => 'running', 'updated_at' => now()])) {
            return;
        }
        if (Carbon::parse($run->created_at)->lessThan(now()->subDay())) {
            $this->finish($run->id, 'cancelled', 'expired_schedule');

            return;
        }
        $settings = app(MonitoringSettings::class)->read();
        $consent = self::CONSENTS[$run->task] ?? null;
        if (! $consent || ! $settings[$consent] || $run->origin !== Brand::profile()['origin'] || ! $this->ready($run->task)) {
            $this->finish($run->id, 'cancelled', 'consent_scope_or_connection_changed');

            return;
        }
        try {
            match ($run->task) {
                'network' => app(SiteScanQueue::class)->enqueue(false),
                'dependencies' => app(DependencyAdvisories::class)->run(),
                'search_console' => app(GoogleSearchConsole::class)->sync((string) (app(IntegrationVault::class)->read('search_console')['selected_property'] ?? '')),
                'pagespeed' => app(PageSpeedMetrics::class)->measure(),
                'cloudflare' => app(CloudflareWaf::class)->inspect(),
            };
            $this->finish($run->id, 'completed', $run->task === 'network' ? 'assessment_queued' : 'snapshot_saved');
        } catch (ProviderUnavailable|ConnectionException) {
            $this->finish($run->id, 'failed', 'provider_or_assessment_unavailable');
            app(SecurityAlerts::class)->raise('scheduled_check_failure', 'warning', $run->task);
        }
    }

    private function ready(string $task): bool
    {
        if ($task === 'network') {
            return app(SiteOwnership::class)->verified() && ! DB::table('white_label_site_scans')->whereIn('status', ['queued', 'running'])->exists();
        }
        if ($task === 'dependencies') {
            return true;
        }
        $connection = app(IntegrationVault::class)->read($task);

        return $connection !== null && ($task !== 'search_console' || ! empty($connection['selected_property']));
    }

    private function finish(int $id, string $status, string $code): void
    {
        DB::table('white_label_scheduled_runs')->where('id', $id)->update(['status' => $status, 'result_code' => $code, 'updated_at' => now()]);
    }
}
