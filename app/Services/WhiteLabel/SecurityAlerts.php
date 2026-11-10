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
        // Unique bucket key provides an atomic one-hour cooldown across concurrent requests.
        $fingerprint = hash('sha256', $kind.'|'.$subject.'|'.now()->format('Y-m-d-H'));
        DB::table('white_label_alerts')->insertOrIgnore([
            'fingerprint' => $fingerprint, 'kind' => $kind, 'severity' => $severity, 'created_at' => now(),
        ]);
    }

    public function deliver(): int
    {
        $email = app(MonitoringSettings::class)->read()['alert_email'];
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 0;
        }
        $count = 0;
        // Bounded cron delivery; no SMTP work runs in a visitor request.
        $pending = DB::table('white_label_alerts')->whereNull('acknowledged_at')->where('created_at', '>', now()->subDay())
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')->from('white_label_alert_deliveries')->whereColumn('alert_id', 'white_label_alerts.id');
            })->orderBy('id')->limit(20)->get();
        foreach ($pending as $alert) {
            if (! DB::table('white_label_alert_deliveries')->insertOrIgnore(['alert_id' => $alert->id, 'status' => 'pending', 'created_at' => now()])) {
                continue;
            }
            $claimed = DB::table('white_label_alert_deliveries')->where('alert_id', $alert->id)->value('id');
            try {
                Mail::raw('Security review required: '.$alert->kind.'. Severity: '.$alert->severity.'. Open your website Security Center for details. This is a signal, not proof of an attack.', function ($message) use ($email): void {
                    $message->to($email)->subject('Website security review');
                });
                DB::table('white_label_alert_deliveries')->where('id', $claimed)->update(['status' => 'sent']);
                $count++;
            } catch (Throwable) {
                // Delivery failure is retained without SMTP credentials or provider exception text.
                DB::table('white_label_alert_deliveries')->where('id', $claimed)->update(['status' => 'failed', 'error_code' => 'mail_transport_failed']);
            }
        }

        return $count;
    }
}
