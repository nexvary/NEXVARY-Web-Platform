<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Mailbox\InboxSynchronization;
use App\MailCenter\Providers\Provider;
use App\Models\MailAccount;
use App\Models\MailMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class InboxController
{
    public function index(Request $request): Response
    {
        $accounts = $this->accounts($request)->orderBy('id')->get(['id', 'address', 'enabled']);
        $accountId = $request->integer('account');
        abort_if($accountId && ! $accounts->contains('id', $accountId), 404);

        $messages = MailMessage::query()->whereIn('mail_account_id', $accountId ? [$accountId] : $accounts->modelKeys())
            ->latest('received_at')->orderByDesc('id')->simplePaginate(25)->withQueryString()
            ->through(fn (MailMessage $message): array => [
                'id' => $message->id,
                'accountId' => $message->mail_account_id,
                'url' => route('admin.mail-center.inbox.message', $message, absolute: false),
                'sender' => $message->sender,
                'subject' => $message->subject,
                'snippet' => $message->snippet,
                'receivedAt' => $message->received_at->toIso8601String(),
                'unread' => $message->unread,
            ]);

        return Inertia::render('admin/mail-center/inbox', [
            'accounts' => $accounts->map(fn (MailAccount $account): array => [
                'id' => $account->id,
                'address' => $account->address,
                'syncUrl' => $account->enabled ? route('admin.mail-center.inbox.sync', $account, absolute: false) : null,
            ]),
            'selected' => $accountId ?: null,
            'messages' => $messages,
            'syncResult' => $request->session()->get('mail.inbox.result'),
            'indexUrl' => route('admin.mail-center.inbox.index', absolute: false),
            'draftsUrl' => route('admin.mail-center.index', absolute: false),
            'accountsUrl' => route('admin.mail-center.accounts.index', absolute: false),
        ]);
    }

    public function sync(Request $request, InboxSynchronization $synchronization, int $account): RedirectResponse
    {
        $mailbox = $this->accounts($request)->where('enabled', true)->findOrFail($account);

        $status = $synchronization->sync($mailbox);

        return to_route('admin.mail-center.inbox.index', ['account' => $mailbox->id], 303)
            ->with('mail.inbox.result', $status);
    }

    /** @return Builder<MailAccount> */
    private function accounts(Request $request): Builder
    {
        return MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())
            ->whereIn('provider', [Provider::Google->value, Provider::Microsoft->value, 'custom']);
    }
}
