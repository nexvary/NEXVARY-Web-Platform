<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\MailCenter\Transport\CustomMailProbe;
use App\Models\MailAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class CustomAccountController
{
    public function store(Request $request, CustomMailProbe $probe): RedirectResponse
    {
        $data = $request->validate([
            'address' => ['required', 'string', 'email:rfc', 'max:254'],
            'smtp_host' => ['required', 'string', 'max:253'],
            'smtp_port' => ['required', 'integer', 'in:465,587'],
            'smtp_password' => ['required', 'string', 'max:1024'],
            'imap_host' => ['required', 'string', 'max:253'],
            'imap_password' => ['required', 'string', 'max:1024'],
        ]);
        $address = $data['address'];
        unset($data['address']);

        try {
            $probe->verify($address, $data);
        } catch (ProviderAuthorizationFailed) {
            throw ValidationException::withMessages(['smtp_host' => __('mail_center.connection_failed')]);
        }

        MailAccount::query()->updateOrCreate([
            'user_id' => $request->user()->getAuthIdentifier(),
            'provider' => 'custom',
            'remote_id_hash' => hash('sha256', strtolower($address)),
        ], [
            'address' => $address,
            'credentials' => $data,
            'access_expires_at' => null,
        ]);

        return to_route('admin.mail-center.accounts.index', status: 303)->with('mail.account.result', 'linked');
    }
}
