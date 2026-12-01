<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Composition\FormattedBody;
use App\MailCenter\Confidential\ConfidentialMessages;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class ConfidentialReadController
{
    public function __invoke(Request $request, ConfidentialMessages $messages, FormattedBody $format): Response
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        abort_unless(config('nexvary.edition') === 'mail-center' && config('mail-center.confidential')
            && $request->isSecure() && is_string($host) && strcasecmp($request->getHost(), $host) === 0, 404);

        $redeeming = $request->isMethod('POST');
        $token = $redeeming ? $request->post('access_token') : null;
        $password = $redeeming ? $request->post('confidential_password') : null;
        $message = is_string($token) ? $messages->redeem($token, is_string($password) ? $password : null) : null;
        if (isset($message['html'])) {
            $message['html'] = $format->sanitize($message['html'], activeLinks: false);
        }

        return response()->view('mail-center.confidential-read', [
            'message' => $message,
            'unavailable' => $redeeming && $message === null,
        ], $redeeming && $message === null ? 404 : 200);
    }
}
