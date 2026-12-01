<?php

declare(strict_types=1);

namespace App\MailCenter\Confidential;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use SensitiveParameter;

final class GoogleRecipientIdentity
{
    public static function configured(): bool
    {
        return filled(config('mail-center.recipient_google.client_id'))
            && filled(config('mail-center.recipient_google.client_secret'));
    }

    public function authorize(string $callback, string $state, #[SensitiveParameter] string $verifier): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('mail-center.recipient_google.client_id'),
            'redirect_uri' => $callback,
            'response_type' => 'code',
            'scope' => 'openid email',
            'state' => $state,
            'prompt' => 'select_account',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function verifiedAddress(string $callback, #[SensitiveParameter] string $code, #[SensitiveParameter] string $verifier): ?string
    {
        try {
            $token = Http::asForm()->acceptJson()->withoutRedirecting()->connectTimeout(4)->timeout(8)
                ->post('https://oauth2.googleapis.com/token', [
                    'client_id' => config('mail-center.recipient_google.client_id'),
                    'client_secret' => config('mail-center.recipient_google.client_secret'),
                    'redirect_uri' => $callback,
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'code_verifier' => $verifier,
                ]);
            $access = $token->successful() ? $token->json('access_token') : null;
            if (! is_string($access) || ! preg_match('/^[\x21-\x7e]{1,16000}$/D', $access)
                || strcasecmp((string) $token->json('token_type'), 'Bearer') !== 0) {
                return null;
            }
            $result = Http::acceptJson()->withToken($access)->withoutRedirecting()->connectTimeout(4)->timeout(8)
                ->get('https://openidconnect.googleapis.com/v1/userinfo');
        } catch (ConnectionException) {
            return null;
        }

        $address = $result->successful() ? $result->json('email') : null;
        if (! is_string($address) || strlen($address) > 254 || filter_var($address, FILTER_VALIDATE_EMAIL) === false
            || $result->json('email_verified') !== true || ! is_string($result->json('sub')) || blank($result->json('sub'))) {
            return null;
        }

        // Google is authoritative for Gmail and accounts in their verified Workspace domain.
        $domain = strtolower(substr(strrchr($address, '@'), 1));
        $workspace = $result->json('hd');

        return $domain === 'gmail.com' || (is_string($workspace) && strtolower($workspace) === $domain)
            ? $address
            : null;
    }
}
