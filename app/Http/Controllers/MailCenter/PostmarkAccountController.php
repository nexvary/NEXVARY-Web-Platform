<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Domains\DomainDiagnostics;
use App\MailCenter\Providers\PostmarkServer;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class PostmarkAccountController
{
    public function __invoke(Request $request, PostmarkServer $postmark, DomainDiagnostics $domains): RedirectResponse
    {
        $data = $request->validate([
            'address' => ['required', 'string', 'email:rfc', 'max:254', 'not_regex:/[\x00-\x1f\x7f]/'],
            'mail_provider_token' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]{12,200}$/D'],
        ]);
        $owner = (int) $request->user()->getAuthIdentifier();
        if (! $domains->senderVerified($owner, $data['address'])) {
            throw ValidationException::withMessages(['address' => __('mail_center.postmark_sender_domain')]);
        }

        try {
            $serverId = $postmark->verify($data['mail_provider_token']);
        } catch (ProviderAuthorizationFailed) {
            throw ValidationException::withMessages(['mail_provider_token' => __('mail_center.postmark_connection_failed')]);
        }

        MailAccount::query()->updateOrCreate([
            'user_id' => $owner,
            'provider' => PostmarkServer::PROVIDER,
            'remote_id_hash' => hash('sha256', $serverId."\0".strtolower($data['address'])),
        ], [
            'address' => $data['address'],
            'credentials' => ['server_token' => $data['mail_provider_token']],
        ]);

        return to_route('admin.mail-center.accounts.index', status: 303)->with('mail.account.result', 'linked');
    }
}
