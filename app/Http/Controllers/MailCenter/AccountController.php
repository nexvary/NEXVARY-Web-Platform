<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Providers\PostmarkServer;
use App\MailCenter\Providers\Provider;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\Models\MailAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

final class AccountController
{
    public function index(Request $request): InertiaResponse
    {
        $providers = array_map(fn (Provider $provider): array => [
            'id' => $provider->value,
            'name' => $provider->label(),
            'connectUrl' => $provider->oauth()->configured()
                ? route('admin.mail-center.accounts.connect', $provider->value, absolute: false)
                : null,
        ], Provider::cases());

        $default = MailAccount::defaultId((int) $request->user()->getAuthIdentifier());
        $accounts = MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())
            ->orderBy('provider')->orderBy('id')
            ->get(['id', 'provider', 'address', 'access_expires_at', 'enabled', 'smtp_verified_at', 'last_synced_at', 'sync_failed'])
            ->map(fn (MailAccount $account): array => [
                'id' => $account->id,
                'provider' => Provider::nameFor($account->provider),
                'enabled' => $account->enabled,
                'lastSyncedAt' => $account->last_synced_at?->toIso8601String(),
                'syncFailed' => $account->sync_failed,
                'isDefault' => $account->getKey() === $default,
                'reconnectUrl' => $this->reconnectUrl($account),
                'inboxUrl' => $account->enabled && $account->provider !== PostmarkServer::PROVIDER
                    ? route('admin.mail-center.inbox.index', ['account' => $account->id], absolute: false)
                    : null,
                'enabledUrl' => route('admin.mail-center.accounts.enabled', $account, absolute: false),
                'disconnectUrl' => route('admin.mail-center.accounts.destroy', $account, absolute: false),
                'defaultUrl' => route('admin.mail-center.accounts.default', $account, absolute: false),
                'senderVerified' => $account->smtp_verified_at !== null,
                'verifySenderUrl' => $account->provider === 'custom'
                    ? route('admin.mail-center.accounts.verify-sender', $account, absolute: false)
                    : null,
                'sendOnly' => $account->provider === PostmarkServer::PROVIDER,
                'custom' => $account->provider === 'custom',
                'address' => $account->address,
                'accessExpired' => $account->access_expires_at?->isPast() ?? true,
            ]);

        return Inertia::render('admin/mail-center/accounts', [
            'providers' => $providers,
            'accounts' => $accounts,
            'result' => $request->session()->get('mail.account.result'),
            'exportUrl' => route('admin.mail-center.data.export', absolute: false),
            'domainsUrl' => route('admin.mail-center.domains.index', absolute: false),
            'postmarkUrl' => route('admin.mail-center.accounts.postmark.store', absolute: false),
            'customUrl' => route('admin.mail-center.accounts.custom.store', absolute: false),
            'draftsUrl' => route('admin.mail-center.index', absolute: false),
        ]);
    }

    public function connect(Request $request, Provider $provider, ?int $account = null): Response
    {
        $oauth = $provider->oauth();
        abort_unless($oauth->configured(), 404);
        if ($account !== null) {
            MailAccount::query()->where('user_id', $request->user()->getAuthIdentifier())
                ->where('provider', $provider->value)->findOrFail($account, ['id']);
        }
        $state = bin2hex(random_bytes(32));
        $verifier = bin2hex(random_bytes(32));
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        $request->session()->put($this->sessionKey($provider), [
            'state' => $state,
            'verifier' => $verifier,
            'owner' => $request->user()->getAuthIdentifier(),
            'account' => $account,
            'expires_at' => now()->addMinutes(10)->getTimestamp(),
        ]);

        return Inertia::location($oauth->authorizationUrl($this->callbackUrl($provider), $state, $challenge));
    }

    public function callback(Request $request, Provider $provider): RedirectResponse
    {
        $sessionKey = $this->sessionKey($provider);
        $flow = $request->session()->get($sessionKey);
        $state = $request->query('state');
        if (! is_array($flow) || ! is_string($state) || strlen($state) !== 64 || ! hash_equals($flow['state'], $state)) {
            return $this->result('failed');
        }

        $request->session()->forget($sessionKey);
        $oauth = $provider->oauth();
        $code = $request->query('code');
        if ($flow['owner'] !== $request->user()->getAuthIdentifier()
            || $flow['expires_at'] <= now()->getTimestamp()
            || ! $oauth->configured() || $request->query('error') !== null
            || ! is_string($code) || blank($code) || strlen($code) > 8192) {
            return $this->result('failed');
        }

        try {
            $mailbox = $oauth->exchange($this->callbackUrl($provider), $code, $flow['verifier']);
        } catch (ProviderAuthorizationFailed) {
            return $this->result('failed');
        }

        $identity = [
            'user_id' => $request->user()->getAuthIdentifier(),
            'provider' => $provider->value,
            'remote_id_hash' => hash('sha256', $mailbox->identifier),
        ];
        $grant = [
            'address' => $mailbox->address,
            'credentials' => $mailbox->credentials,
            'access_expires_at' => now()->addSeconds($mailbox->expiresIn),
        ];
        $account = $flow['account'] ?? null;
        if ($account === null) {
            MailAccount::query()->updateOrCreate($identity, $grant);

            return $this->result('linked');
        }

        $reconnected = DB::transaction(function () use ($account, $identity, $grant): bool {
            $linked = MailAccount::query()->where($identity)->lockForUpdate()->find($account);
            if ($linked === null) {
                return false;
            }
            $linked->fill($grant)->save();

            return true;
        });

        return $this->result($reconnected ? 'reconnected' : 'reconnect_mismatch');
    }

    private function reconnectUrl(MailAccount $account): ?string
    {
        $provider = Provider::tryFrom($account->provider);

        return $provider?->oauth()->configured()
            ? route('admin.mail-center.accounts.reconnect', ['provider' => $provider->value, 'account' => $account->id], absolute: false)
            : null;
    }

    private function callbackUrl(Provider $provider): string
    {
        $origin = rtrim((string) config('app.url'), '/');
        abort_unless(parse_url($origin, PHP_URL_SCHEME) === 'https' || app()->environment(['local', 'testing']), 503);

        return $origin.route('admin.mail-center.accounts.callback', $provider->value, absolute: false);
    }

    private function sessionKey(Provider $provider): string
    {
        return 'mail.oauth.'.$provider->value;
    }

    private function result(string $status): RedirectResponse
    {
        return to_route('admin.mail-center.accounts.index')->with('mail.account.result', $status);
    }
}
