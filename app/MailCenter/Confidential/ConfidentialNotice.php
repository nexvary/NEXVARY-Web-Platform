<?php

declare(strict_types=1);

namespace App\MailCenter\Confidential;

use App\MailCenter\Delivery\DeliveryState;
use App\MailCenter\Delivery\StagingRecipients;
use App\Models\MailAccount;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use App\Models\MailLibraryItem;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

final class ConfidentialNotice
{
    public function queue(int $owner, int $id, MailAccount $mailbox, string $recipient, string $link, CarbonImmutable $when): void
    {
        if (! StagingRecipients::allows([$recipient]) || MailLibraryItem::anySuppressed($owner, [$recipient])) {
            throw ValidationException::withMessages(['notice_recipient' => __('mail_center.staging_recipient_blocked')]);
        }

        // Reserve an outbox draft ID without leaving an editable copy of the confidential notice.
        $placeholder = MailDraft::query()->forceCreate(['user_id' => $owner]);
        MailDelivery::query()->create([
            'draft_id' => $placeholder->id,
            'mail_account_id' => $mailbox->id,
            'dispatch_at' => $when,
            'state' => DeliveryState::Queued->value,
            'attempts' => 0,
            'message' => [
                'from' => $mailbox->address,
                'name' => null,
                'replyTo' => null,
                'to' => [$recipient],
                'cc' => [],
                'bcc' => [],
                'subject' => __('mail_center.confidential_notice_subject'),
                'body' => __('mail_center.confidential_notice_body', ['link' => $link]),
                'attachments' => [],
                'confidential_notice_id' => $id,
            ],
        ]);
        $placeholder->delete();
    }
}
