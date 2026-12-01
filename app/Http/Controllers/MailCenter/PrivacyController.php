<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Composition\AttachmentMetadata;
use App\MailCenter\Composition\DefaultSenderIdentity;
use App\MailCenter\Composition\DraftPrivacy;
use App\MailCenter\StandaloneModules;
use App\Models\MailAccount;
use App\Models\MailAttachment;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use App\Models\MailIdentity;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final class PrivacyController
{
    public function __invoke(Request $request, DraftPrivacy $privacy, AttachmentMetadata $metadata, DefaultSenderIdentity $defaults, int $draft): Response
    {
        $owner = (int) $request->user()->getAuthIdentifier();
        $mail = MailDraft::query()->where('user_id', $owner)->findOrFail($draft);
        $identityId = $request->integer('identity');
        $identities = MailIdentity::availableTo($owner)->get();
        $preferred = $mail->reply_context['accountId'] ?? MailAccount::defaultId($owner);
        $inspect = $this->inspectorEnabled();
        $mailboxIdentities = $identities->where('mail_account_id', $preferred);
        $mailboxDefault = $inspect && $preferred !== null ? ($defaults->forMailboxes([(int) $preferred])[(int) $preferred] ?? null) : null;
        $selected = $identityId ? $identities->findOrFail($identityId)
            : ($mailboxIdentities->find($mailboxDefault) ?? $mailboxIdentities->first() ?? $identities->first());

        $delivery = MailDelivery::forOwner($owner)->where('draft_id', $mail->id)->first();
        $canQueue = $delivery === null || $delivery->canRequeue();
        $attachments = $mail->attachments()->orderBy('id')->get([
            'id', 'name', 'media_type', 'size', ...($inspect ? ['contents'] : []),
        ]);
        $attachmentWarnings = [];
        $attachmentInfo = $attachments->map(function (MailAttachment $file) use ($inspect, $privacy, $metadata, $mail, &$attachmentWarnings): array {
            $entry = $file->toArray();
            if ($inspect) {
                $review = $privacy->inspectAttachmentName($file->name);
                $entry['name'] = $review['name'];
                if ($review['warning']) {
                    $attachmentWarnings[] = $file->id;
                }
                $entry['metadata'] = null;
                if ($metadata->supports($file->media_type)) {
                    $analysis = $metadata->inspect($file);
                    $format = MailAttachment::FILE_TYPES[$file->media_type];
                    $entry['metadata'] = [
                        'format' => strtoupper($format),
                        'blocks' => $analysis['blocks'] ?? [],
                        'readable' => $analysis !== null,
                        'copyUrl' => empty($analysis['blocks']) ? null
                            : route($format === 'png' ? 'admin.mail-center.privacy.png-copy' : 'admin.mail-center.privacy.clean-copy', [$mail, $file], false),
                    ];
                }
            }

            return $entry;
        });

        return Inertia::render('admin/mail-center/privacy', [
            'identities' => $identities->map(fn (MailIdentity $identity): array => ['id' => $identity->id, 'label' => $identity->label]),
            'selected' => $selected?->id,
            'preview' => $selected ? $privacy->inspect($selected, $mail) : null,
            'attachmentInfo' => $attachmentInfo,
            'pngCopyToken' => $inspect ? $request->session()->token() : null,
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

    public function cleanCopy(Request $request, AttachmentMetadata $metadata, int $draft, int $attachment): HttpResponse
    {
        abort_unless($this->inspectorEnabled(), 404);
        $owner = (int) $request->user()->getAuthIdentifier();
        $file = MailDraft::query()->where('user_id', $owner)->findOrFail($draft)
            ->attachments()->findOrFail($attachment);
        abort_unless($metadata->supports($file->media_type), 404);
        $request->validate(['confirm_clean_copy' => ['accepted']]);

        $analysis = $metadata->inspect($file, copy: true);
        abort_if(empty($analysis['blocks']) || ! is_string($analysis['copy'] ?? null), 422);

        return response($analysis['copy'], 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="metadata-cleaned.'.MailAttachment::FILE_TYPES[$file->media_type].'"',
        ]);
    }

    private function inspectorEnabled(): bool
    {
        return StandaloneModules::enabled('privacy_inspector');
    }
}
