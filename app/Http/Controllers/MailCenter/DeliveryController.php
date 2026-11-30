<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Composition\DraftPrivacy;
use App\MailCenter\Composition\FormattedBody;
use App\MailCenter\Delivery\DeliveryState;
use App\Models\MailAttachment;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use App\Models\MailIdentity;
use App\Models\MailLibraryItem;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class DeliveryController
{
    public function index(Request $request): Response
    {
        $view = match (true) {
            $request->routeIs('admin.mail-center.outbox.sent') => 'sent',
            $request->routeIs('admin.mail-center.outbox.scheduled') => 'scheduled',
            default => 'outbox',
        };
        $deliveries = MailDelivery::forOwner((int) $request->user()->getAuthIdentifier());
        match ($view) {
            'sent' => $deliveries->where('state', DeliveryState::Accepted->value)->latest('updated_at')->latest('id'),
            'scheduled' => $deliveries->where('state', DeliveryState::Queued->value)->where('attempts', 0)->where('dispatch_at', '>', now())->orderBy('dispatch_at')->orderBy('id'),
            default => $deliveries->latest('id'),
        };

        $deliveries = $deliveries->simplePaginate(25)
            ->through(fn (MailDelivery $delivery): array => [
                'id' => $delivery->id,
                'subject' => $delivery->message['subject'],
                'from' => $delivery->message['from'],
                'state' => $delivery->state,
                'activityAt' => ($delivery->state === DeliveryState::Accepted->value ? $delivery->updated_at : $delivery->dispatch_at)->toIso8601String(),
                'cancelUrl' => $delivery->state === DeliveryState::Queued->value
                    ? route('admin.mail-center.outbox.cancel', $delivery->id, absolute: false)
                    : null,
            ]);

        return Inertia::render('admin/mail-center/outbox', [
            'deliveries' => $deliveries,
            'view' => $view,
            'views' => [
                'outbox' => route('admin.mail-center.outbox.index', absolute: false),
                'sent' => route('admin.mail-center.outbox.sent', absolute: false),
                'scheduled' => route('admin.mail-center.outbox.scheduled', absolute: false),
            ],
            'draftsUrl' => route('admin.mail-center.index', absolute: false),
        ]);
    }

    public function queue(Request $request, DraftPrivacy $privacy, FormattedBody $format, int $draft): RedirectResponse
    {
        $data = $request->validate([
            'identity' => ['required', 'integer', 'min:1'],
            'dispatch_at' => ['nullable', 'date_format:Y-m-d\\TH:i:sP', 'after:now'],
            'confirm_delivery' => ['accepted'],
            'delivery_token' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
        ]);
        $owner = (int) $request->user()->getAuthIdentifier();
        $draft = MailDraft::query()->where('user_id', $owner)->findOrFail($draft);
        $identity = MailIdentity::forOwner($owner)->where('active', true)
            ->whereHas('mailbox', fn ($mailbox) => $mailbox->where('enabled', true)->sendCapable())->with(['mailbox', 'replyMailbox'])
            ->findOrFail($data['identity']);
        $attachments = $draft->attachments()->orderBy('id')->get();
        if (! hash_equals($privacy->deliveryToken($draft, $identity, $attachments->modelKeys()), $data['delivery_token'])) {
            throw ValidationException::withMessages(['confirm_delivery' => __('mail_center.preview_changed')])
                ->redirectTo(route('admin.mail-center.privacy', ['draft' => $draft, 'identity' => $identity->id]));
        }
        $to = $draft->recipients ?? [];
        $cc = $draft->recipient_groups['cc'] ?? [];
        $bcc = $draft->recipient_groups['bcc'] ?? [];
        $recipients = [...$to, ...$cc, ...$bcc];
        $html = $draft->body_format === MailDraft::FORMATTED ? $format->render($draft->body ?? '') : null;
        $body = $html === null ? $draft->body : $format->text($html);
        if ($recipients === [] || blank($draft->subject) || blank($body)) {
            throw ValidationException::withMessages([
                'confirm_delivery' => __('mail_center.complete_draft'),
            ]);
        }
        if (MailLibraryItem::anySuppressed($owner, $recipients)) {
            throw ValidationException::withMessages(['confirm_delivery' => __('mail_center.suppressed_recipient')]);
        }
        $body .= ($identity->signature ? "\n\n".$identity->signature : '');
        $message = [
            'from' => $identity->mailbox->address,
            'name' => $identity->display_name,
            'replyTo' => $identity->replyMailbox?->address,
            'to' => $to,
            'cc' => $cc,
            'bcc' => $bcc,
            'subject' => $draft->subject,
            'body' => $body,
            ...($draft->reply_context === null ? [] : ['replyContext' => $draft->reply_context]),
            ...($html === null ? [] : ['htmlBody' => $format->appendSignature($html, $identity->signature)]),
            'attachments' => $attachments->map(fn (MailAttachment $file): array => [
                'name' => $file->name,
                'contentType' => $file->media_type,
                'contentBytes' => $file->contents,
            ])->all(),
        ];
        $dispatchAt = isset($data['dispatch_at']) ? CarbonImmutable::parse($data['dispatch_at'])->utc() : now()->utc();
        $delivery = MailDelivery::query()->firstOrCreate(['draft_id' => $draft->id], [
            'mail_account_id' => $identity->mail_account_id,
            'message' => $message,
            'state' => DeliveryState::Queued->value,
            'dispatch_at' => $dispatchAt,
        ]);
        if (! $delivery->wasRecentlyCreated) {
            MailDelivery::query()->whereKey($delivery->id)->where('state', DeliveryState::Cancelled->value)
                ->update([
                    'mail_account_id' => $identity->mail_account_id,
                    'message' => (new MailDelivery(['message' => $message]))->getAttributes()['message'],
                    'state' => DeliveryState::Queued->value,
                    'attempts' => 0,
                    'dispatch_at' => $dispatchAt,
                ]);
        }

        return to_route('admin.mail-center.outbox.index', status: 303);
    }

    public function cancel(Request $request, int $delivery): RedirectResponse
    {
        $item = MailDelivery::forOwner((int) $request->user()->getAuthIdentifier())->findOrFail($delivery);
        MailDelivery::query()->whereKey($item->id)->where('state', DeliveryState::Queued->value)
            ->update(['state' => DeliveryState::Cancelled->value]);

        return to_route('admin.mail-center.outbox.index', status: 303);
    }
}
