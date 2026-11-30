<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Mailbox\InboxSearch;
use App\MailCenter\Mailbox\InboxSynchronization;
use App\MailCenter\Providers\Provider;
use App\Models\MailAccount;
use App\Models\MailMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class InboxController
{
    public function index(Request $request, InboxSearch $search): Response
    {
        $accounts = $this->accounts($request)->orderBy('id')->get(['id', 'address', 'enabled']);
        $accountId = $request->integer('account');
        abort_if($accountId && ! $accounts->contains('id', $accountId), 404);

        $filters = $this->filters($request);
        $read = $filters['read'] ?? 'all';
        $starred = isset($filters['star']);
        $sort = $filters['sort'] ?? 'newest';
        $direction = $sort === 'oldest' ? 'asc' : 'desc';

        $criteria = $this->searchCriteria($request);
        $query = MailMessage::query()->whereIn('mail_account_id', $accountId ? [$accountId] : $accounts->modelKeys())
            ->when($read !== 'all', fn (Builder $messages) => $messages->where('unread', $read === 'unread'))
            ->when($starred, fn (Builder $messages) => $messages->where('starred', true))
            ->orderBy('received_at', $direction)->orderBy('id', $direction);

        $limited = false;
        if ($criteria !== null) {
            ['matches' => $matches, 'limited' => $limited] = $search->matching($query, $criteria);
            $page = LengthAwarePaginator::resolveCurrentPage();
            $messages = new LengthAwarePaginator($matches->forPage($page, 25)->values(), $matches->count(), 25, $page, [
                'path' => $request->url(),
            ]);
        } else {
            $messages = $query->simplePaginate(25);
        }
        $messages->appends($filters + ($accountId ? ['account' => $accountId] : []))
            ->through(fn (MailMessage $message): array => [
                'id' => $message->id,
                'accountId' => $message->mail_account_id,
                'url' => route('admin.mail-center.inbox.message', $message, absolute: false),
                'sender' => $message->sender,
                'subject' => $message->subject,
                'snippet' => $message->snippet,
                'receivedAt' => $message->received_at->toIso8601String(),
                'unread' => $message->unread,
                'starred' => $message->starred,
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
            'starred' => $starred,
            'actionResult' => $request->session()->get('mail.inbox.action'),
            'sort' => $sort,
            'messages' => $messages,
            'search' => $criteria,
            'searchKey' => $filters['search'] ?? null,
            'searchLimited' => $limited,
            'searchUrl' => route('admin.mail-center.inbox.search', absolute: false),
            'syncResult' => $request->session()->get('mail.inbox.result'),
            'indexUrl' => route('admin.mail-center.inbox.index', absolute: false),
            'draftsUrl' => route('admin.mail-center.index', absolute: false),
            'accountsUrl' => route('admin.mail-center.accounts.index', absolute: false),
        ]);
    }

    public function search(Request $request): RedirectResponse
    {
        $terms = ['nullable', 'string', 'max:120'];
        $criteria = $request->validate([
            'mail_search_sender' => $terms,
            'mail_search_subject' => $terms,
            'mail_search_preview' => $terms,
            'mail_search_after' => ['nullable', 'date_format:Y-m-d'],
            'mail_search_before' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:mail_search_after'],
        ]);
        $accountId = $request->integer('account', 0);
        abort_if($accountId && ! $this->accounts($request)->whereKey($accountId)->exists(), 404);

        $key = Str::random(32);
        $request->session()->put('mail.inbox.search', [
            'key' => $key,
            'owner' => (int) $request->user()->getAuthIdentifier(),
            'expires' => now()->addMinutes(15)->getTimestamp(),
            'criteria' => Crypt::encrypt($criteria),
        ]);

        return to_route('admin.mail-center.inbox.index',
            ['search' => $key] + ($accountId ? ['account' => $accountId] : []) + $this->filters($request), 303);
    }

    public function clearSearch(Request $request): RedirectResponse
    {
        $filters = $this->filters($request);
        $saved = $request->session()->get('mail.inbox.search');
        if (isset($filters['search']) && is_array($saved) && hash_equals($saved['key'], $filters['search'])
            && $saved['owner'] === (int) $request->user()->getAuthIdentifier()) {
            $request->session()->forget('mail.inbox.search');
        }
        unset($filters['search']);
        $accountId = $request->integer('account');

        return to_route('admin.mail-center.inbox.index', $filters + ($accountId ? ['account' => $accountId] : []), 303);
    }

    private function searchCriteria(Request $request): ?array
    {
        $key = $request->query('search');
        if ($key === null) {
            return null;
        }

        $saved = $request->session()->get('mail.inbox.search');
        abort_unless(is_string($key) && is_array($saved) && hash_equals($saved['key'], $key)
            && $saved['owner'] === (int) $request->user()->getAuthIdentifier(), 404);
        if ($saved['expires'] <= now()->getTimestamp()) {
            $request->session()->forget('mail.inbox.search');
            abort(404);
        }

        return Crypt::decrypt($saved['criteria']);
    }

    public function sync(Request $request, InboxSynchronization $synchronization, int $account): RedirectResponse
    {
        $mailbox = $this->accounts($request)->where('enabled', true)->findOrFail($account);

        $status = Cache::lock('mailbox-sync:'.$mailbox->id, 90)
            ->get(fn () => $synchronization->sync($mailbox)) ?: 'changed';

        return to_route('admin.mail-center.inbox.index', ['account' => $mailbox->id] + $this->filters($request), 303)
            ->with('mail.inbox.result', $status);
    }

    private function filters(Request $request): array
    {
        $read = $request->query('read');
        $search = $request->query('search');

        return array_filter([
            'search' => is_string($search) && preg_match('/^[A-Za-z0-9]{32}$/D', $search) ? $search : null,
            'read' => in_array($read, ['read', 'unread'], true) ? $read : null,
            'sort' => $request->query('sort') === 'oldest' ? 'oldest' : null,
            'star' => $request->query('star') === '1' ? '1' : null,
        ]);
    }

    /** @return Builder<MailAccount> */
    private function accounts(Request $request): Builder
    {
        return MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())
            ->whereIn('provider', [Provider::Google->value, Provider::Microsoft->value, 'custom']);
    }
}
