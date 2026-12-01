<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Composition\DraftPrivacy;
use App\MailCenter\Composition\FormattedBody;
use App\MailCenter\Composition\MailBrand;
use App\MailCenter\Delivery\DeliveryState;
use App\MailCenter\Delivery\StagingRecipients;
use App\Models\MailAttachment;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use App\Models\MailIdentity;
use App\Models\MailLibraryItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $owner = (int) $request->user()->getAuthIdentifier();
        $deliveries = MailDelivery::forOwner($owner)
            ->withExists(['draft' => fn ($draft) => $draft->where('user_id', $owner)]);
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
                'activityAt' => ($delivery->state === DeliveryState::Queued->value ? $delivery->dispatch_at : $delivery->updated_at)->toIso8601String(),
                'cancelUrl' => $delivery->state === DeliveryState::Queued->value
                    ? route('admin.mail-center.outbox.cancel', $delivery->id, absolute: false)
                    : null,
                'reviewUrl' => $delivery->draft_exists && $delivery->canRequeue()
                    ? route('admin.mail-center.privacy', $delivery->draft_id, absolute: false)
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
        DB::transaction(function () use ($privacy, $format, $draft, $data, $owner): void {
            $draft = MailDraft::query()->where('user_id', $owner)->lockForUpdate()->findOrFail($draft);
            $identity = MailIdentity::forOwner($owner)->where('active', true)
                ->whereHas('mailbox', fn ($mailbox) => $mailbox->where('enabled', true)->sendCapable())->with(['mailbox', 'replyMailbox'])
                ->lockForUpdate()->findOrFail($data['identity']);
            $delivery = MailDelivery::forOwner($owner)->where('draft_id', $draft->id)->lockForUpdate()->first();
            $attachments = $draft->attachments()->orderBy('id')->get();
            if (! hash_equals($privacy->deliveryToken($draft, $identity, $attachments->modelKeys(), $delivery?->reviewRevision()), $data['delivery_token'])) {
                throw ValidationException::withMessages(['confirm_delivery' => __('mail_center.preview_changed')])
                    ->redirectTo(route('admin.mail-center.privacy', ['draft' => $draft, 'identity' => $identity->id]));
            }
            $message = $this->confirmedMessage($draft, $identity, $attachments, $format);
            if ($delivery !== null && ! $delivery->canRequeue()) {
                return;
            }

            $dispatchAt = isset($data['dispatch_at']) ? CarbonImmutable::parse($data['dispatch_at'])->utc() : now()->utc();
            $retryAt = $delivery !== null && $delivery->attempts > 0
                ? $delivery->dispatch_at->getTimestamp()
                : ($delivery?->message['retry_not_before'] ?? null);
            if (is_int($retryAt) && $retryAt > now()->getTimestamp()) {
                $message['retry_not_before'] = $retryAt;
                $dispatchAt = $dispatchAt->max(CarbonImmutable::createFromTimestampUTC($retryAt));
            }
            $delivery ??= new MailDelivery(['draft_id' => $draft->id]);
            $delivery->fill([
                'mail_account_id' => $identity->mail_account_id,
                'message' => $message,
                'state' => DeliveryState::Queued->value,
                'attempts' => 0,
                'dispatch_at' => $dispatchAt,
            ])->save();
        }, attempts: 3);

        return to_route('admin.mail-center.outbox.index', status: 303);
    }

    private function confirmedMessage(MailDraft $draft, MailIdentity $identity, Collection $attachments, FormattedBody $format): array
    {
        $to = $draft->recipients ?? [];
        $cc = $draft->recipient_groups['cc'] ?? [];
        $bcc = $draft->recipient_groups['bcc'] ?? [];
        $recipients = [...$to, ...$cc, ...$bcc];
        $html = $format->draftHtml($draft);
        $body = $html === null ? $draft->body : $format->text($html);
        if ($recipients === [] || blank($draft->subject) || blank($body)) {
            throw ValidationException::withMessages([
                'confirm_delivery' => __('mail_center.complete_draft'),
            ]);
        }
        if (MailLibraryItem::anySuppressed((int) $draft->user_id, $recipients)) {
            throw ValidationException::withMessages(['confirm_delivery' => __('mail_center.suppressed_recipient')]);
        }
        if (! StagingRecipients::allows($recipients)) {
            throw ValidationException::withMessages(['confirm_delivery' => __('mail_center.staging_recipient_blocked')]);
        }
        $body .= $identity->signature ? "\n\n".$identity->signature : '';

        $branding = app(MailBrand::class);
        $brand = $branding->forDraft($identity->mailbox, $draft);
        if ($html !== null) {
            $html = $format->appendSignature($html, $identity->signature);
            if ($brand !== null) {
                $html = $branding->html($brand, $html);
                $body = $brand['label']."\n\n".$body;
            }
        }

        return [
            'from' => $identity->senderAddress(),
            'name' => $identity->display_name,
            'replyTo' => $identity->replyMailbox?->address,
            'to' => $to,
            'cc' => $cc,
            'bcc' => $bcc,
            'subject' => $draft->subject,
            'body' => $body,
            ...($draft->reply_context === null ? [] : ['replyContext' => $draft->reply_context]),
            ...($html === null ? [] : ['htmlBody' => $html]),
            'attachments' => [...$attachments->map(fn (MailAttachment $file): array => [
                'name' => $file->name,
                'contentType' => $file->media_type,
                'contentBytes' => $file->contents,
            ])->all(), ...array_values($brand['assets'] ?? [])],
        ];
    }

    public function cancel(Request $request, int $delivery): RedirectResponse
    {
        $item = MailDelivery::forOwner((int) $request->user()->getAuthIdentifier())->findOrFail($delivery);
        MailDelivery::query()->whereKey($item->id)->where('state', DeliveryState::Queued->value)
            ->update(['state' => DeliveryState::Cancelled->value]);

        return to_route('admin.mail-center.outbox.index', status: 303);
    }
}
