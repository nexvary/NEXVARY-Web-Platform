<?php

declare(strict_types=1);

namespace App\MailCenter\Providers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use SensitiveParameter;

abstract class ConfiguredOAuthProvider implements OAuthProvider
{
    abstract protected function provider(): Provider;

    abstract protected function authorizeEndpoint(): string;

    abstract protected function tokenEndpoint(): string;

    /** @return array{string, string} */
    abstract protected function mailbox(#[SensitiveParameter] string $accessToken): array;

    abstract protected function scopes(): string;

    protected function authorizationOptions(): array
    {
        return [];
    }

    final public function configured(): bool
    {
        return filled($this->clientSetting('client_id')) && filled($this->clientSetting('client_secret'));
    }

    final public function authorizationUrl(string $callback, string $state, #[SensitiveParameter] string $challenge): string
    {
        return $this->authorizeEndpoint().'?'.http_build_query([
            'client_id' => $this->clientSetting('client_id'),
            'redirect_uri' => $callback,
            'response_type' => 'code',
            'scope' => $this->scopes(),
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
            ...$this->authorizationOptions(),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    final public function exchange(string $callback, #[SensitiveParameter] string $code, #[SensitiveParameter] string $verifier): OAuthMailbox
    {
        try {
            $grant = $this->grant([
                'grant_type' => 'authorization_code',
                'redirect_uri' => $callback,
                'code' => $code,
                'code_verifier' => $verifier,
            ]);
            [$identifier, $address] = $this->mailbox($grant->accessToken);
            if (blank($identifier) || strlen($identifier) > 255 || strlen($address) > 254 || filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
                throw new ProviderAuthorizationFailed;
            }

            return new OAuthMailbox($identifier, $address, $grant->credentials(), $grant->expiresIn);
        } catch (ConnectionException) {
            throw new ProviderAuthorizationFailed;
        }
    }

    final public function refresh(#[SensitiveParameter] string $refreshToken): OAuthGrant
    {
        try {
            return $this->grant(['grant_type' => 'refresh_token', 'refresh_token' => $refreshToken], $refreshToken);
        } catch (ConnectionException) {
            throw new ProviderAuthorizationFailed;
        }
    }

    private function grant(#[SensitiveParameter] array $parameters, #[SensitiveParameter] ?string $fallbackRefresh = null): OAuthGrant
    {
        $response = Http::asForm()->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(15)
            ->post($this->tokenEndpoint(), [
                'client_id' => $this->clientSetting('client_id'),
                'client_secret' => $this->clientSetting('client_secret'),
                ...$parameters,
            ]);
        $data = $response->successful() ? $response->json() : null;
        if (! is_array($data)) {
            throw new ProviderAuthorizationFailed;
        }

        $access = $data['access_token'] ?? null;
        $refresh = $data['refresh_token'] ?? $fallbackRefresh;
        $expires = filter_var($data['expires_in'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 86400]]);
        if (! is_string($access) || blank($access) || strlen($access) > 16000 || preg_match('/[\x00-\x20\x7f]/', $access)
            || ! is_string($refresh) || blank($refresh) || strlen($refresh) > 16000 || $expires === false
            || ! is_string($data['token_type'] ?? null) || strcasecmp($data['token_type'], 'Bearer') !== 0) {
            throw new ProviderAuthorizationFailed;
        }

        return new OAuthGrant($access, $refresh, $expires);
    }

    protected function profile(string $url, #[SensitiveParameter] string $token): array
    {
        $response = Http::acceptJson()->withToken($token)->withoutRedirecting()->connectTimeout(5)->timeout(15)->get($url);
        $profile = $response->successful() ? $response->json() : null;
        if (! is_array($profile)) {
            throw new ProviderAuthorizationFailed;
        }

        return $profile;
    }

    protected function profileString(array $profile, string $key): string
    {
        return is_string($profile[$key] ?? null) ? $profile[$key] : '';
    }

    private function clientSetting(string $name): ?string
    {
        return config('mail-center.oauth.'.$this->provider()->value.'.'.$name);
    }
}
