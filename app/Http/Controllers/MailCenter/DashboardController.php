<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Delivery\DeliveryState;
use App\MailCenter\Providers\Provider;
use App\Models\MailAccount;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use App\Models\MailMessage;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController
{
    public function __invoke(Request $request): Response
    {
        $owner = (int) $request->user()->getAuthIdentifier();
        $accounts = MailAccount::query()->where('user_id', $owner)->get(['id', 'provider', 'access_expires_at']);
        $inbox = MailMessage::query()->whereIn('mail_account_id', $accounts->modelKeys());
        $delivery = MailDelivery::forOwner($owner);
        $outcomes = (clone $delivery)->selectRaw('state, count(*) as total')->groupBy('state')->pluck('total', 'state');
        $today = CarbonImmutable::today('UTC');
        $firstDay = $today->subDays(6);
        $received = (clone $inbox)->where('received_at', '>=', $firstDay)->where('received_at', '<', $today->addDay())
            ->selectRaw('date(received_at) as day, count(*) as total')->groupByRaw('date(received_at)')->pluck('total', 'day');

        return Inertia::render('admin/mail-center/dashboard', [
            'counts' => [
                'drafts' => MailDraft::query()->where('user_id', $owner)->count(),
                'inbox' => (clone $inbox)->count(),
                'unread' => (clone $inbox)->where('unread', true)->count(),
                'accounts' => $accounts->count(),
                'scheduled' => (clone $delivery)->where('state', DeliveryState::Queued->value)->where('dispatch_at', '>', now())->count(),
                'accepted' => (int) ($outcomes[DeliveryState::Accepted->value] ?? 0),
                'failed' => (int) ($outcomes[DeliveryState::Failed->value] ?? 0),
                'deferred' => (int) ($outcomes[DeliveryState::Deferred->value] ?? 0),
            ],
            'history' => array_map(function (int $offset) use ($firstDay, $received): array {
                $day = $firstDay->addDays($offset)->toDateString();

                return ['day' => $day, 'received' => (int) ($received[$day] ?? 0)];
            }, range(0, 6)),
            'providers' => $accounts->groupBy('provider')->map(fn ($items, string $provider): array => [
                'id' => $provider,
                'label' => Provider::tryFrom($provider)?->label() ?? 'SMTP / IMAP',
                'accounts' => $items->count(),
                'expired' => $items->filter(fn (MailAccount $item): bool => $item->access_expires_at?->isPast() ?? false)->count(),
            ])->values(),
            'draftsUrl' => route('admin.mail-center.index', absolute: false),
        ]);
    }
}
