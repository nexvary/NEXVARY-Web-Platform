<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Delivery\DeliveryState;
use App\MailCenter\Domains\DomainDiagnostics;
use App\MailCenter\Providers\AccountRevoker;
use App\Models\MailAccount;
use App\Models\MailDelivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AccountSettingsController
{
    public function enabled(Request $request, int $account): RedirectResponse
    {
        $request->validate(['enabled' => ['required', 'boolean']]);
        $owner = $request->user()->getAuthIdentifier();
        $enabled = $request->boolean('enabled');
        DB::transaction(function () use ($owner, $account, $enabled): void {
            $mailbox = MailAccount::query()->where('user_id', $owner)->lockForUpdate()->findOrFail($account);
            $mailbox->enabled = $enabled;
            $mailbox->save();
            if (! $enabled) {
                DB::table('mail_account_preferences')->where('user_id', $owner)->where('mail_account_id', $mailbox->id)->delete();
            }
        });

        return to_route('admin.mail-center.accounts.index', status: 303);
    }

    public function default(Request $request, int $account): RedirectResponse
    {
        $owner = $request->user()->getAuthIdentifier();
        DB::transaction(function () use ($owner, $account): void {
            $mailbox = MailAccount::query()->where('user_id', $owner)->where('enabled', true)->sendCapable()->lockForUpdate()->findOrFail($account);
            DB::table('mail_account_preferences')->upsert(
                [['user_id' => $owner, 'mail_account_id' => $mailbox->id]],
                ['user_id'],
                ['mail_account_id'],
            );
        });

        return to_route('admin.mail-center.accounts.index', status: 303);
    }

    public function verifySender(Request $request, DomainDiagnostics $diagnostics, int $account): RedirectResponse
    {
        $owner = (int) $request->user()->getAuthIdentifier();
        $mailbox = MailAccount::query()->where('user_id', $owner)->where('provider', 'custom')->findOrFail($account);
        $verified = $diagnostics->senderVerified($owner, $mailbox->address);

        DB::transaction(function () use ($owner, $account, $verified): void {
            $mailbox = MailAccount::query()->where('user_id', $owner)->where('provider', 'custom')->lockForUpdate()->findOrFail($account);
            $mailbox->smtp_verified_at = $verified ? now() : null;
            $mailbox->save();
            if (! $verified) {
                DB::table('mail_account_preferences')->where('user_id', $owner)->where('mail_account_id', $account)->delete();
            }
        });

        return to_route('admin.mail-center.accounts.index', status: 303)
            ->with('mail.account.result', $verified ? 'sender_verified' : 'sender_unverified');
    }

    public function destroy(Request $request, AccountRevoker $revoker, int $account): RedirectResponse
    {
        $owner = $request->user()->getAuthIdentifier();
        [$provider, $credentials] = DB::transaction(function () use ($owner, $account): array {
            $mailbox = MailAccount::query()->where('user_id', $owner)->lockForUpdate()->findOrFail($account);
            if ($mailbox->enabled || MailDelivery::query()->where('mail_account_id', $account)->where('state', DeliveryState::Sending->value)->exists()) {
                throw ValidationException::withMessages(['disconnect' => __('mail_center.disconnect_pending')]);
            }

            $provider = $mailbox->provider;
            $credentials = $mailbox->credentials;
            $mailbox->delete();

            return [$provider, $credentials];
        });

        return to_route('admin.mail-center.accounts.index', status: 303)
            ->with('mail.account.result', $revoker->revoke($provider, $credentials));
    }
}
