<?php

declare(strict_types=1);

namespace App\MailCenter\Providers;

use App\MailCenter\Mailbox\AccountAccess;
use App\MailCenter\StandaloneModules;
use App\Models\MailAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class GoogleSenderAliases
{
    private const ENDPOINT = 'https://gmail.googleapis.com/gmail/v1/users/me/settings/sendAs';

    public function __construct(private readonly AccountAccess $access) {}

    public function allows(MailAccount $mailbox, string $address): bool
    {
        if ($mailbox->provider !== Provider::Google->value || ! StandaloneModules::enabled('privacy_inspector')) {
            return false;
        }
        try {
            $response = Http::acceptJson()->withToken($this->access->token($mailbox))->withoutRedirecting()
                ->connectTimeout(4)->timeout(8)->withOptions(['progress' => static function ($total, $received): void {
                    if ($total > 131072 || $received > 131072) {
                        throw new ProviderAuthorizationFailed;
                    }
                }])->get(self::ENDPOINT);
        } catch (ConnectionException|ProviderAuthorizationFailed) {
            return false;
        }
        if (! $response->successful() || strlen($response->body()) > 131072 || ! is_array($entries = $response->json('sendAs'))) {
            return false;
        }

        foreach ($entries as $entry) {
            if (is_array($entry) && ($entry['verificationStatus'] ?? null) === 'accepted'
                && ($entry['sendAsEmail'] ?? null) === $address) {
                return true;
            }
        }

        return false;
    }
}
