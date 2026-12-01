<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Composition\CorrespondenceDraft;
use App\MailCenter\Composition\DraftPrivacy;
use App\MailCenter\Mailbox\InboundAttachments;
use App\MailCenter\Mailbox\InboxActions;
use App\MailCenter\Mailbox\InboxConversation;
use App\MailCenter\Mailbox\MessageAction;
use App\MailCenter\Mailbox\MessageDetailReader;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\MailCenter\StandaloneModules;
use App\Models\MailAccount;
use App\Models\MailAttachment;
use App\Models\MailDraft;
use App\Models\MailMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as DownloadResponse;

final class MessageController
{
    public function show(Request $request, MessageDetailReader $reader, InboxConversation $conversations, CorrespondenceDraft $composer, DraftPrivacy $privacy, int $message): Response
    {
        $item = $this->ownedMessage($request, $message);
        $mailbox = MailAccount::query()->findOrFail($item->mail_account_id);
        $details = $this->details($reader, $mailbox, $item);
        $headers = $details['headers'] ?? [];

        return Inertia::render('admin/mail-center/message', [
            'message' => [
                'subject' => $item->subject,
                'sender' => $item->sender,
                'snippet' => $item->snippet,
                'body' => $details['body'] ?? null,
                'headers' => $headers,
                'headerExposure' => $headers !== [] && StandaloneModules::enabled('privacy_inspector')
                    ? $privacy->deliveredHeaders($headers) : null,
                'attachments' => array_map(fn (array $attachment): array => [
                    'key' => $attachment['key'],
                    'name' => $attachment['name'],
                    'size' => $attachment['size'],
                    'url' => route('admin.mail-center.inbox.attachment', ['message' => $item, 'key' => $attachment['key']], false),
                ], $details['attachments'] ?? []),
                'providerAvailable' => $details !== null,
                'hasAttachments' => $details['hasAttachments'] ?? false,
                'unread' => $item->unread,
            ],
            'composeActions' => collect($composer->available($mailbox, $item, $details))->mapWithKeys(fn (string $mode): array => [
                $mode => route('admin.mail-center.inbox.compose', ['message' => $item, 'mode' => $mode], false),
            ]),
            'stateActions' => collect(InboxActions::available($mailbox, $item))->mapWithKeys(fn (MessageAction $action): array => [
                $action->value => route('admin.mail-center.inbox.state', ['message' => $item, 'action' => $action->value], false),
            ]),
            'actionResult' => $request->session()->get('mail.inbox.action'),
            'conversation' => $conversations->relatedTo($item)->map(fn (MailMessage $related): array => [
                'id' => $related->id,
                'subject' => $related->subject,
                'sender' => $related->sender,
                'receivedAt' => $related->received_at->toIso8601String(),
                'url' => route('admin.mail-center.inbox.message', $related, false),
            ]),
            'imapInbox' => $mailbox->provider === 'custom',
            'inboxUrl' => route('admin.mail-center.inbox.index', ['account' => $item->mail_account_id], false),
        ]);
    }

    public function compose(Request $request, MessageDetailReader $reader, CorrespondenceDraft $composer, InboundAttachments $attachments, int $message, string $mode): RedirectResponse
    {
        $item = $this->ownedMessage($request, $message);
        $mailbox = MailAccount::query()->findOrFail($item->mail_account_id);
        $options = $request->validate([
            'attachment_keys' => ['sometimes', 'array', 'list', 'max:'.MailAttachment::MAX_COUNT],
            'attachment_keys.*' => ['required', 'distinct', 'string', 'regex:/^[a-f0-9]{64}$/D'],
        ]);
        $details = $this->details($reader, $mailbox, $item);
        $fields = $composer->prepare($mailbox, $item, $details, $mode);
        $messageUrl = route('admin.mail-center.inbox.message', $item);
        if ($fields === null) {
            throw ValidationException::withMessages(['compose' => __('mail_center.compose_source_changed')])->redirectTo($messageUrl);
        }
        $files = [];
        $requested = $options['attachment_keys'] ?? [];
        if ($mode === 'forward' && $requested !== []) {
            $listed = array_values(array_filter($details['attachments'] ?? [], fn (array $file): bool => in_array($file['key'], $requested, true)));
            try {
                if (count($listed) !== count($requested)) {
                    throw new ProviderAuthorizationFailed;
                }
                $files = $attachments->forwardFiles($mailbox, $item->remote_id, $listed);
            } catch (ProviderAuthorizationFailed) {
                throw ValidationException::withMessages(['compose' => __('mail_center.forward_attachments_failed')])->redirectTo($messageUrl);
            }
        }
        $draft = DB::transaction(function () use ($fields, $files, $request): MailDraft {
            $draft = new MailDraft($fields);
            $draft->user_id = $request->user()->getAuthIdentifier();
            $draft->save();
            $draft->attachments()->createMany($files);

            return $draft;
        });

        return to_route('admin.mail-center.drafts.edit', $draft, 303);
    }

    public function changeState(Request $request, InboxActions $actions, int $message, MessageAction $action): RedirectResponse
    {
        $item = $this->ownedMessage($request, $message);
        $mailbox = MailAccount::query()->findOrFail($item->mail_account_id);
        $status = $actions->apply($mailbox, $item, $action);
        $next = $action->movesMessage() && $status === 'succeeded'
            ? to_route('admin.mail-center.inbox.index', ['account' => $mailbox->id], 303)
            : to_route('admin.mail-center.inbox.message', $item, 303);

        return $next->with('mail.inbox.action', [
            'status' => $status,
            'message' => __('mail_center.mailbox_action_'.$status),
        ]);
    }

    public function attachment(Request $request, InboundAttachments $attachments, int $message, string $key): DownloadResponse
    {
        $item = $this->ownedMessage($request, $message);
        abort_unless($item->remote_id, 404);
        try {
            $file = $attachments->download(MailAccount::query()->findOrFail($item->mail_account_id), $item->remote_id, $key);
        } catch (ProviderAuthorizationFailed) {
            abort(404);
        }
        abort_if($file === null, 404);

        return InboxAttachmentResponse::make($file);
    }

    private function details(MessageDetailReader $reader, MailAccount $mailbox, MailMessage $message): ?array
    {
        if (! $message->remote_id || ! $mailbox->enabled) {
            return null;
        }
        try {
            return $reader->read($mailbox, $message->remote_id);
        } catch (ProviderAuthorizationFailed) {
            return null;
        }
    }

    private function ownedMessage(Request $request, int $message): MailMessage
    {
        $accounts = MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())->select('id');

        return MailMessage::query()->whereIn('mail_account_id', $accounts)->findOrFail($message);
    }
}
