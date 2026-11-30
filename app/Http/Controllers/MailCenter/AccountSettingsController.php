<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\Models\MailAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            $mailbox = MailAccount::query()->where('user_id', $owner)->where('enabled', true)->whereIn('provider', ['google', 'microsoft'])->lockForUpdate()->findOrFail($account);
            DB::table('mail_account_preferences')->upsert(
                [['user_id' => $owner, 'mail_account_id' => $mailbox->id]],
                ['user_id'],
                ['mail_account_id'],
            );
        });

        return to_route('admin.mail-center.accounts.index', status: 303);
    }
}
