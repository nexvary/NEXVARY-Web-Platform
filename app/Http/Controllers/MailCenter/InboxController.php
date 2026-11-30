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

        $filters = $this->filters($request);
        $read = $filters['read'] ?? 'all';
        $sort = $filters['sort'] ?? 'newest';
        $direction = $sort === 'oldest' ? 'asc' : 'desc';

        $messages = MailMessage::query()->whereIn('mail_account_id', $accountId ? [$accountId] : $accounts->modelKeys())
            ->when($read !== 'all', fn (Builder $messages) => $messages->where('unread', $read === 'unread'))
            ->orderBy('received_at', $direction)->orderBy('id', $direction)->simplePaginate(25)->withQueryString()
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
                'syncUrl' => $account->enabled ? route('admin.mail-center.inbox.sync', ['account' => $account] + $filters, absolute: false) : null,
                'foldersUrl' => $account->enabled ? route('admin.mail-center.inbox.folders', $account, absolute: false) : null,
            ]),
            'selected' => $accountId ?: null,
            'read' => $read,
            'sort' => $sort,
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

        return to_route('admin.mail-center.inbox.index', ['account' => $mailbox->id] + $this->filters($request), 303)
            ->with('mail.inbox.result', $status);
    }

    private function filters(Request $request): array
    {
        $read = $request->query('read');

        return array_filter([
            'read' => in_array($read, ['read', 'unread'], true) ? $read : null,
            'sort' => $request->query('sort') === 'oldest' ? 'oldest' : null,
        ]);
    }

    /** @return Builder<MailAccount> */
    private function accounts(Request $request): Builder
    {
        return MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())
            ->whereIn('provider', [Provider::Google->value, Provider::Microsoft->value, 'custom']);
    }
}
