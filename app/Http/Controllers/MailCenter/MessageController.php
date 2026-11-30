<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Mailbox\MessageDetailReader;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use App\Models\MailMessage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class MessageController
{
    public function show(Request $request, MessageDetailReader $reader, int $message): Response
    {
        $accounts = MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())->pluck('id');
        $item = MailMessage::query()->whereIn('mail_account_id', $accounts)->findOrFail($message);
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
                'providerAvailable' => $details !== null,
            ],
            'inboxUrl' => route('admin.mail-center.inbox.index', ['account' => $item->mail_account_id], false),
        ]);
    }
}
