<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Mailbox\InboundAttachments;
use App\MailCenter\Mailbox\InboxConversation;
use App\MailCenter\Mailbox\MessageDetailReader;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use App\Models\MailMessage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response as DownloadResponse;

final class MessageController
{
    public function show(Request $request, MessageDetailReader $reader, InboxConversation $conversations, int $message): Response
    {
        $item = $this->ownedMessage($request, $message);
        $details = null;
        if ($item->remote_id) {
            try {
                $details = $reader->read(MailAccount::query()->findOrFail($item->mail_account_id), $item->remote_id);
            } catch (ProviderAuthorizationFailed) {
                // Keep the locally available snippet when provider detail is unavailable.
            }
        }

        return Inertia::render('admin/mail-center/message', [
            'message' => [
                'subject' => $item->subject,
                'sender' => $item->sender,
                'snippet' => $item->snippet,
                'body' => $details['body'] ?? null,
                'headers' => $details['headers'] ?? [],
                'attachments' => array_map(fn (array $attachment): array => [
                    'name' => $attachment['name'],
                    'size' => $attachment['size'],
                    'url' => route('admin.mail-center.inbox.attachment', ['message' => $item, 'key' => $attachment['key']], false),
                ], $details['attachments'] ?? []),
                'providerAvailable' => $details !== null,
            ],
            'conversation' => $conversations->relatedTo($item)->map(fn (MailMessage $related): array => [
                'id' => $related->id,
                'subject' => $related->subject,
                'sender' => $related->sender,
                'receivedAt' => $related->received_at->toIso8601String(),
                'url' => route('admin.mail-center.inbox.message', $related, false),
            ]),
            'inboxUrl' => route('admin.mail-center.inbox.index', ['account' => $item->mail_account_id], false),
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

        $fallback = preg_match('/^[ -~]+$/D', $file['name']) ? $file['name'] : 'attachment.'.$file['extension'];

        return response($file['contents'], 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $file['name'], $fallback),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function ownedMessage(Request $request, int $message): MailMessage
    {
        $accounts = MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())->select('id');

        return MailMessage::query()->whereIn('mail_account_id', $accounts)->findOrFail($message);
    }
}
