<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Composition\DefaultSenderIdentity;
use App\MailCenter\Composition\MailBrand;
use App\MailCenter\Providers\GoogleSenderAliases;
use App\MailCenter\StandaloneModules;
use App\Models\MailAccount;
use App\Models\MailIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class IdentityController
{
    public function index(Request $request, DefaultSenderIdentity $defaults): Response
    {
        $owner = (int) $request->user()->getAuthIdentifier();
        $enabled = StandaloneModules::enabled('privacy_inspector');
        $available = $enabled ? MailIdentity::availableTo($owner)->pluck('id', 'id') : collect();
        $identities = MailIdentity::forOwner($owner)->with('mailbox:id,address')
            ->latest('id')->get();
        $preferred = $enabled ? $defaults->forMailboxes($identities->pluck('mail_account_id')->unique()->values()->all()) : [];

        $identities = $identities->map(fn (MailIdentity $identity): array => [
            'id' => $identity->id,
            'label' => $identity->label,
            'name' => $identity->display_name,
            'accountId' => $identity->mail_account_id,
            'alias' => $identity->sender_alias,
            'accountAddress' => $identity->mailbox->address,
            'replyId' => $identity->reply_account_id,
            'signature' => $identity->signature,
            'locale' => $identity->locale,
            'active' => $identity->active,
            'defaultForMailbox' => $available->has($identity->id) && ($preferred[$identity->mail_account_id] ?? null) === $identity->id,
            'defaultUrl' => $available->has($identity->id)
                ? route('admin.mail-center.identities.default', $identity, false) : null,
            'updateUrl' => route('admin.mail-center.identities.update', $identity, false),
        ]);

        $branding = StandaloneModules::enabled('rich_templates');
        $accounts = MailAccount::query()->where('user_id', $owner)->sendCapable()->orderBy('id')->get()
            ->map(fn (MailAccount $mailbox): array => [
                'id' => $mailbox->id,
                'address' => $mailbox->address,
                'provider' => $mailbox->provider,
                'brandUrl' => $branding ? route('admin.mail-center.identities.brand', $mailbox, false) : null,
                'brand' => $mailbox->mail_brand ? [
                    ...collect($mailbox->mail_brand)->only(['label', 'color', 'font', 'layout'])->all(),
                    'assets' => array_keys($mailbox->mail_brand['assets']),
                ] : null,
            ]);

        return Inertia::render('admin/mail-center/identities', [
            'aliasesEnabled' => $enabled,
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

    public function setDefault(Request $request, int $identity, DefaultSenderIdentity $defaults): RedirectResponse
    {
        abort_unless(StandaloneModules::enabled('privacy_inspector'), 404);
        $owner = (int) $request->user()->getAuthIdentifier();
        $sender = MailIdentity::availableTo($owner)->findOrFail($identity);
        $settings = $request->validate(['preferred' => ['required', 'boolean']]);
        $defaults->update($sender, (bool) $settings['preferred']);

        return to_route('admin.mail-center.identities.index', status: 303);
    }

    public function brand(Request $request, MailBrand $brand, int $account): RedirectResponse
    {
        abort_unless(StandaloneModules::enabled('rich_templates'), 404);
        $mailbox = MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())->sendCapable()->findOrFail($account);
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'label' => [Rule::requiredIf($request->boolean('enabled')), 'nullable', 'string', 'max:80'],
            'color' => [Rule::requiredIf($request->boolean('enabled')), 'nullable', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'font' => [Rule::requiredIf($request->boolean('enabled')), Rule::in(MailBrand::FONTS)],
            'layout' => [Rule::requiredIf($request->boolean('enabled')), Rule::in(MailBrand::LAYOUTS)],
            'logo' => ['nullable', 'file', 'max:32'],
            'seal' => ['nullable', 'file', 'max:32'],
            'remove_logo' => ['sometimes', 'boolean'],
            'remove_seal' => ['sometimes', 'boolean'],
        ]);
        $profile = null;
        if ($request->boolean('enabled')) {
            $assets = $mailbox->mail_brand['assets'] ?? [];
            foreach (MailBrand::SLOTS as $slot) {
                if ($request->hasFile($slot)) {
                    $assets[$slot] = $brand->image($slot, $request->file($slot));
                } elseif ($request->boolean('remove_'.$slot)) {
                    unset($assets[$slot]);
                }
            }
            $profile = collect($data)->only(['label', 'color', 'font', 'layout'])->all() + ['assets' => $assets];
        }
        $mailbox->forceFill(['mail_brand' => $profile])->save();

        return back(303);
    }

    public function destroy(Request $request, int $identity): RedirectResponse
    {
        MailIdentity::forOwner((int) $request->user()->getAuthIdentifier())->findOrFail($identity)->delete();

        return back(303);
    }

    private function payload(Request $request): array
    {
        $account = Rule::in(MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())
            ->sendCapable()->pluck('id')->all());

        $fields = $request->validate([
            'mail_account_id' => ['required', 'integer', $account],
            'sender_alias' => ['nullable', 'string', 'email:rfc', 'max:254'],
            'reply_account_id' => ['nullable', 'integer', $account],
            'label' => ['required', 'string', 'max:100'],
            'display_name' => ['nullable', 'string', 'max:100', 'not_regex:/[\r\n]/'],
            'mail_signature' => ['present', 'nullable', 'string', 'max:3000'],
            'locale' => ['required', Rule::in(['ar', 'en'])],
            'active' => ['required', 'boolean'],
        ]);

        if (filled($fields['sender_alias'] ?? null)) {
            $mailbox = MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())
                ->where('enabled', true)->sendCapable()->findOrFail($fields['mail_account_id']);
            if (! app(GoogleSenderAliases::class)->allows($mailbox, $fields['sender_alias'])) {
                throw ValidationException::withMessages(['sender_alias' => __('mail_center.sender_alias_unverified')]);
            }
        } elseif (! StandaloneModules::enabled('privacy_inspector') && config('nexvary.edition') !== 'mail-center') {
            unset($fields['sender_alias']);
        }

        $fields['signature'] = $fields['mail_signature'];
        unset($fields['mail_signature']);

        return $fields;
    }
}
