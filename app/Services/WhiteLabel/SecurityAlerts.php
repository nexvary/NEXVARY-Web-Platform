<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class SecurityAlerts
{
    public function raise(string $kind, string $severity, string $subject): void
    {
        $fingerprint = hash('sha256', $kind.'|'.$subject.'|'.now()->format('Y-m-d-H'));
        DB::table('white_label_alerts')->insertOrIgnore([
            'fingerprint' => $fingerprint, 'kind' => $kind, 'severity' => $severity, 'created_at' => now(),
        ]);
    }

    public function deliver(): int
    {
        // A lost worker may have already sent its message. Never blindly resend that state.
        $stale = DB::table('white_label_alert_deliveries')->where('status', 'pending')
            ->where(function ($query): void {
                $query->where('claimed_at', '<', now()->subMinutes(15))
                    ->orWhere(fn ($legacy) => $legacy->whereNull('claimed_at')->where('created_at', '<', now()->subMinutes(15)));
            })->limit(100)->pluck('id');
        if ($stale->isNotEmpty()) {
            DB::table('white_label_alert_deliveries')->whereIn('id', $stale)->where('status', 'pending')->update(['status' => 'uncertain', 'error_code' => 'worker_interrupted', 'next_attempt_at' => null, 'finished_at' => now()]);
            DB::table('white_label_delivery_attempts')->whereIn('delivery_id', $stale)->where('status', 'pending')->update(['status' => 'uncertain', 'error_code' => 'worker_interrupted', 'finished_at' => now()]);
        }
        $email = app(MonitoringSettings::class)->read()['alert_email'];
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 0;
        }
        $fresh = DB::table('white_label_alerts')->whereNull('acknowledged_at')->where('created_at', '>', now()->subDay())
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('white_label_alert_deliveries')->whereColumn('alert_id', 'white_label_alerts.id'))
            ->orderBy('id')->limit(20)->get();
        foreach ($fresh as $alert) {
            DB::table('white_label_alert_deliveries')->insertOrIgnore([
                'alert_id' => $alert->id, 'status' => 'queued', 'attempts' => 0, 'max_attempts' => 3, 'next_attempt_at' => now(), 'created_at' => now(),
            ]);
        }
        $pending = DB::table('white_label_alert_deliveries')->whereIn('status', ['queued', 'failed'])
            ->whereNotNull('next_attempt_at')->where('next_attempt_at', '<=', now())->whereColumn('attempts', '<', 'max_attempts')
            ->orderBy('id')->limit(20)->get();
        $sent = 0;
        foreach ($pending as $delivery) {
            $alert = DB::table('white_label_alerts')->where('id', $delivery->alert_id)->whereNull('acknowledged_at')->first();
            if (! $alert) {
                DB::table('white_label_alert_deliveries')->where('id', $delivery->id)->whereIn('status', ['queued', 'failed'])->update(['status' => 'cancelled', 'next_attempt_at' => null]);

                continue;
            }
            $attempt = $delivery->attempts + 1;
            $claimed = DB::transaction(function () use ($delivery, $attempt): bool {
                $updated = DB::table('white_label_alert_deliveries')->where('id', $delivery->id)->where('status', $delivery->status)->where('attempts', $delivery->attempts)
                    ->update(['status' => 'pending', 'attempts' => $attempt, 'claimed_at' => now(), 'next_attempt_at' => null, 'finished_at' => null]);
                if (! $updated) {
                    return false;
                }
                DB::table('white_label_delivery_attempts')->insert(['delivery_id' => $delivery->id, 'attempt' => $attempt, 'status' => 'pending', 'created_at' => now()]);

                return true;
            });
            if (! $claimed) {
                continue;
            }
            try {
                if (config('mail.default') !== 'smtp') {
                    throw new \LogicException('smtp_not_configured');
                }
                config(['mail.mailers.smtp.timeout' => 15]);
                Mail::mailer('smtp')->raw('Security review required: '.$alert->kind.'. Severity: '.$alert->severity.'. Open your website Security Center for details. This is a signal, not proof of an attack.', function ($message) use ($email): void {
                    $message->to($email)->subject('Website security review');
                });
                $status = 'sent';
                $error = null;
                $next = null;
                $sent++;
            } catch (Throwable $failure) {
                $status = 'failed';
                $error = $failure instanceof \LogicException && $failure->getMessage() === 'smtp_not_configured' ? 'smtp_not_configured' : 'mail_transport_failed';
                $next = $error !== 'smtp_not_configured' && $attempt < $delivery->max_attempts ? now()->addMinutes($attempt === 1 ? 2 : 10) : null;
            }
            // Outcome persistence is outside the transport catch: database failures must surface.
            DB::transaction(function () use ($delivery, $attempt, $status, $error, $next): void {
                DB::table('white_label_alert_deliveries')->where('id', $delivery->id)->where('status', 'pending')->where('attempts', $attempt)
                    ->update(['status' => $status, 'error_code' => $error, 'next_attempt_at' => $next, 'finished_at' => now()]);
                DB::table('white_label_delivery_attempts')->where('delivery_id', $delivery->id)->where('attempt', $attempt)
                    ->update(['status' => $status, 'error_code' => $error, 'finished_at' => now()]);
            });
        }

        return $sent;
    }

    public function retry(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $delivery = DB::table('white_label_alert_deliveries')->where('id', $id)->lockForUpdate()->first();
            if (! $delivery || ! in_array($delivery->status, ['failed', 'uncertain'], true) || $delivery->attempts >= 5
                || ($delivery->finished_at && $delivery->finished_at > now()->subMinute()->toDateTimeString())
                || ! DB::table('white_label_alerts')->where('id', $delivery->alert_id)->whereNull('acknowledged_at')->exists()) {
                return false;
            }
            DB::table('white_label_alert_deliveries')->where('id', $id)->update(['status' => 'queued', 'max_attempts' => $delivery->attempts + 1, 'next_attempt_at' => now(), 'error_code' => null]);

            return true;
        });
    }
}
