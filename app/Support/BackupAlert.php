<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as Notifications;
use Throwable;

final class BackupAlert extends Notification
{
    public function __construct(private readonly string $event) {}

    public static function sendOnce(string $event): void
    {
        Log::warning('NEXVARY Backup Manager', ['event' => $event]);
        try {
            $recipient = config('backup.alert_email') ?: config('updates.alert_email');
            if ($recipient && ! app()->runningUnitTests() && Cache::add('backup.alert.'.$event, true, 3600)) {
                Notifications::route('mail', $recipient)->notify(new self($event));
            }
        } catch (Throwable) {
            Log::warning('Backup alert delivery failed');
        }
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('NEXVARY Backup Manager')
            ->line('Storage or recovery needs attention / يرجى مراجعة التخزين والاسترجاع')
            ->line($this->event);
    }
}
