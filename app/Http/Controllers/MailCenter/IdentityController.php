<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Providers\Provider;
use App\Models\MailAccount;
use App\Models\MailIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class IdentityController
{
    public function index(Request $request): Response
    {
        $owner = (int) $request->user()->getAuthIdentifier();
        $identities = MailIdentity::forOwner($owner)->with('mailbox:id,address')
            ->latest('id')->get()->map(fn (MailIdentity $identity): array => [
                'id' => $identity->id,
                'label' => $identity->label,
                'name' => $identity->display_name,
                'accountId' => $identity->mail_account_id,
                'accountAddress' => $identity->mailbox->address,
                'replyId' => $identity->reply_account_id,
                'signature' => $identity->signature,
                'locale' => $identity->locale,
                'active' => $identity->active,
                'updateUrl' => route('admin.mail-center.identities.update', $identity, false),
            ]);

        $accounts = MailAccount::query()->where('user_id', $owner)->whereIn('provider', [Provider::Google->value, Provider::Microsoft->value])->orderBy('id')->get(['id', 'address']);

        return Inertia::render('admin/mail-center/identities', [
            'identities' => $identities,
            'accounts' => $accounts,
            'draftsUrl' => route('admin.mail-center.index', absolute: false),
            'accountsUrl' => route('admin.mail-center.accounts.index', absolute: false),
            'storeUrl' => route('admin.mail-center.identities.store', absolute: false),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        MailIdentity::query()->create($this->payload($request));

        return back(303);
    }

    public function update(Request $request, int $identity): RedirectResponse
    {
        MailIdentity::forOwner((int) $request->user()->getAuthIdentifier())->findOrFail($identity)
            ->update($this->payload($request));

        return back(303);
    }

    public function destroy(Request $request, int $identity): RedirectResponse
    {
        MailIdentity::forOwner((int) $request->user()->getAuthIdentifier())->findOrFail($identity)->delete();

        return back(303);
    }

    private function payload(Request $request): array
    {
        $account = Rule::exists('mail_accounts', 'id')->where('user_id', $request->user()->getAuthIdentifier())
            ->whereIn('provider', [Provider::Google->value, Provider::Microsoft->value]);

        $fields = $request->validate([
            'mail_account_id' => ['required', 'integer', $account],
            'reply_account_id' => ['nullable', 'integer', $account],
            'label' => ['required', 'string', 'max:100'],
            'display_name' => ['nullable', 'string', 'max:100', 'not_regex:/[\r\n]/'],
            'mail_signature' => ['present', 'nullable', 'string', 'max:3000'],
            'locale' => ['required', Rule::in(['ar', 'en'])],
            'active' => ['required', 'boolean'],
        ]);

        $fields['signature'] = $fields['mail_signature'];
        unset($fields['mail_signature']);

        return $fields;
    }
}
