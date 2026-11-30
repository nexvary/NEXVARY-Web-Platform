<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Composition\DraftPrivacy;
use App\Models\MailAccount;
use App\Models\MailAttachment;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use App\Models\MailIdentity;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PrivacyController
{
    public function __invoke(Request $request, DraftPrivacy $privacy, int $draft): Response
    {
        $owner = (int) $request->user()->getAuthIdentifier();
        $mail = MailDraft::query()->where('user_id', $owner)->findOrFail($draft);
        $identityId = $request->integer('identity');
        $identities = MailIdentity::forOwner($owner)->where('active', true)
            ->whereHas('mailbox', fn ($mailbox) => $mailbox->where('enabled', true)->sendCapable())->orderBy('id')->get();
        $preferred = $mail->reply_context['accountId'] ?? MailAccount::defaultId($owner);
        $selected = $identityId ? $identities->findOrFail($identityId)
            : ($identities->firstWhere('mail_account_id', $preferred) ?? $identities->first());

        $delivery = MailDelivery::forOwner($owner)->where('draft_id', $mail->id)->first();
        $canQueue = $delivery === null || $delivery->canRequeue();
        $attachments = $mail->attachments()->orderBy('id')->get(['id', 'name', 'media_type', 'size']);

        $inspect = config('nexvary.edition') === 'mail-center' && config('mail-center.privacy_inspector');
        $attachmentWarnings = [];
        $attachmentInfo = $attachments->map(function (MailAttachment $file) use ($inspect, $privacy, &$attachmentWarnings): array {
            $entry = $file->toArray();
            if ($inspect) {
                $review = $privacy->inspectAttachmentName($file->name);
                $entry['name'] = $review['name'];
                if ($review['warning']) {
                    $attachmentWarnings[] = $file->id;
                }
            }

            return $entry;
        });

        return Inertia::render('admin/mail-center/privacy', [
            'identities' => $identities->map(fn (MailIdentity $identity): array => ['id' => $identity->id, 'label' => $identity->label]),
            'selected' => $selected?->id,
            'preview' => $selected ? $privacy->inspect($selected, $mail) : null,
            'attachmentInfo' => $attachmentInfo,
            'attachmentWarnings' => $attachmentWarnings,
            'otherAccountReference' => $inspect && $selected && $privacy->referencesAnotherAccount($selected, $mail),
            'deliveryToken' => $selected && $canQueue ? $privacy->deliveryToken($mail, $selected, $attachments->modelKeys(), $delivery?->reviewRevision()) : null,
            'requeue' => $delivery?->canRequeue() ?? false,
            'outboxUrl' => route('admin.mail-center.outbox.index', absolute: false),
            'queueUrl' => route('admin.mail-center.outbox.queue', $mail, false),
            'previewUrl' => route('admin.mail-center.privacy', $mail, false),
            'draftUrl' => route('admin.mail-center.drafts.edit', $mail, false),
            'identitiesUrl' => route('admin.mail-center.identities.index', absolute: false),
        ]);
    }
}
