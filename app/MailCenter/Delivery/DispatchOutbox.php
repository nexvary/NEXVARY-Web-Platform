<?php

declare(strict_types=1);

namespace App\MailCenter\Delivery;

use App\MailCenter\Database\MailSchema;
use App\Models\MailDelivery;
use Illuminate\Support\Facades\DB;
use Throwable;

final class DispatchOutbox
{
    private const STALE_AFTER_MINUTES = 30;

    public function __construct(private readonly ProviderSender $sender) {}

    public function __invoke(): void
    {
        if (! MailSchema::ready()) {
            return;
        }

        // A worker can stop after the provider accepted the message. Never automatically resend a stale claim.
        MailDelivery::query()->where('state', DeliveryState::Sending->value)
            ->where('updated_at', '<=', now()->subMinutes(self::STALE_AFTER_MINUTES))
            ->update(['state' => DeliveryState::Deferred->value, 'attempts' => DB::raw('attempts + 1')]);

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
        $delivery = MailDelivery::query()->where('state', DeliveryState::Sending->value)->with('mailbox')->find($id);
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
        $retryApproval = $state === DeliveryState::Failed
            ? ['message' => (new MailDelivery(['message' => $delivery->message + ['retry_after_review' => true]]))->getAttributes()['message']]
            : [];
        MailDelivery::query()->whereKey($id)->where('state', DeliveryState::Sending->value)->update($retryApproval + [
            'state' => $state->value,
            'attempts' => $attempts,
            'dispatch_at' => $result->state === DeliveryState::Queued ? now()->addSeconds(max(60 * 2 ** $attempts, $result->retryAfter)) : $delivery->dispatch_at,
        ]);
    }
}
