<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Confidential\ConfidentialMessages;
use App\MailCenter\Confidential\GoogleRecipientIdentity;
use App\MailCenter\StandaloneModules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class ConfidentialIdentityController
{
    private const PENDING = 'mail.confidential.google_pending';

    public const PROOF = 'mail.confidential.google_proof';

    public function start(Request $request, ConfidentialMessages $messages, GoogleRecipientIdentity $identity): Response
    {
        $callback = $this->callbackUrl($request);
        $token = $request->post('access_token');
        abort_unless(is_string($token) && $messages->needsGoogleIdentity($token), 404);

        $state = bin2hex(random_bytes(32));
        $verifier = bin2hex(random_bytes(48));
        $request->session()->forget(self::PROOF);
        $request->session()->put(self::PENDING, [
            'token' => $token,
            'state' => $state,
            'verifier' => $verifier,
            'expires' => now()->addMinutes(5)->timestamp,
        ]);

        return response()->view('mail-center.confidential-identity', [
            'authorizationUrl' => $identity->authorize($callback, $state, $verifier),
        ]);
    }

    public function finish(Request $request, ConfidentialMessages $messages, GoogleRecipientIdentity $identity): RedirectResponse
    {
        $callback = $this->callbackUrl($request);
        $pending = $request->session()->pull(self::PENDING, []);
        $state = $request->query('state');
        $code = $request->query('code');
        abort_unless(is_string($state) && is_string($code) && strlen($code) <= 2048
            && ($pending['expires'] ?? 0) > now()->timestamp && hash_equals($pending['state'], $state), 404);

        $email = $identity->verifiedAddress($callback, $code, $pending['verifier']);
        abort_unless($email !== null && $messages->needsGoogleIdentity($pending['token'], $email), 404);
        $request->session()->regenerate();
        $request->session()->put(self::PROOF, [
            'message' => hash('sha256', $pending['token']),
            'address' => $email,
            'expires' => now()->addMinutes(5)->timestamp,
        ]);

        return redirect()->to(route('mail-center.confidential.read', absolute: false).'#'.$pending['token'], 303);
    }

    private function callbackUrl(Request $request): string
    {
        $origin = rtrim((string) config('app.url'), '/');
        abort_unless(StandaloneModules::enabled('confidential') && GoogleRecipientIdentity::configured()
            && $request->isSecure() && $origin === $request->getSchemeAndHttpHost(), 404);

        return $origin.route('mail-center.confidential.identity.finish', absolute: false);
    }
}
