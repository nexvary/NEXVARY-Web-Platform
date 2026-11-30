<?php

declare(strict_types=1);

namespace App\MailCenter\Delivery;

use App\MailCenter\Database\MailSchema;
use App\Models\MailDelivery;
use Throwable;

final class DispatchOutbox
{
    public function __construct(private readonly ProviderSender $sender) {}

    public function __invoke(): void
    {
        if (! MailSchema::ready()) {
            return;
        }

        foreach (MailDelivery::query()->where('state', DeliveryState::Queued->value)
            ->whereHas('mailbox', fn ($mailbox) => $mailbox->where('enabled', true))
            ->where('dispatch_at', '<=', now())->orderBy('dispatch_at')->limit(10)->pluck('id') as $id) {
            $this->dispatch((int) $id);
        }
    }

    private function dispatch(int $id): void
    {
        $claimed = MailDelivery::query()->whereKey($id)->where('state', DeliveryState::Queued->value)
            ->where('dispatch_at', '<=', now())->whereHas('mailbox', fn ($mailbox) => $mailbox->where('enabled', true))
            ->update(['state' => DeliveryState::Sending->value]);
        if ($claimed !== 1) {
            return;
        }
        $delivery = MailDelivery::query()->with('mailbox')->find($id);
        if (! $delivery) {
            return;
        }

        try {
            $result = $this->sender->send($delivery);
        } catch (Throwable) {
            // The provider may already have accepted the message. Require review.
            $result = new SendResult(DeliveryState::Deferred);
        }

        $state = $result->state;
        $attempts = $delivery->attempts + 1;
        if ($state === DeliveryState::Queued && $attempts >= 4) {
            $state = DeliveryState::Failed;
        }
        $delivery->update([
            'state' => $state->value,
            'attempts' => $attempts,
            'dispatch_at' => $state === DeliveryState::Queued ? now()->addSeconds(max(60 * 2 ** $attempts, $result->retryAfter)) : $delivery->dispatch_at,
        ]);
    }
}
