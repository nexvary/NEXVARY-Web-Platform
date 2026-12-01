<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Composition\FormattedBody;
use App\MailCenter\Confidential\ConfidentialDomains;
use App\MailCenter\Confidential\ConfidentialMessages;
use App\MailCenter\Confidential\GoogleRecipientIdentity;
use App\MailCenter\StandaloneModules;
use App\Support\SecurityAudit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;

final class ConfidentialReadController
{
    private const ATTACHMENT_GRANT = 'mail.confidential.attachment_grant';

    public function __invoke(Request $request, ConfidentialMessages $messages, FormattedBody $format): Response
    {
        $host = $this->readerHost($request);

        $redeeming = $request->isMethod('POST');
        $token = $redeeming ? $request->post('access_token') : null;
        $password = $redeeming ? $request->post('confidential_password') : null;
        $code = $request->post('confidential_code');
        $recipient = $request->post('confidential_recipient');
        $proof = $request->session()->get(ConfidentialIdentityController::PROOF, []);
        $verifiedAddress = null;
        if ($redeeming && is_string($token) && ($proof['expires'] ?? 0) > now()->timestamp
            && hash_equals($proof['message'], hash('sha256', $token))) {
            $verifiedAddress = $proof['address'];
            $request->session()->forget(ConfidentialIdentityController::PROOF);
        }
        $message = is_string($token)
            ? $messages->redeem($token, is_string($password) ? $password : null,
                static fn (int $id) => SecurityAudit::record($request, 'mail.confidential.opened', ['message_id' => $id]),
                is_string($code) ? $code : null, is_string($recipient) && strlen($recipient) <= 254 ? $recipient : null, $verifiedAddress, $host)
            : null;
        if (isset($message['html'])) {
            $message['html'] = $format->sanitize($message['html'], activeLinks: false);
        }

        $grant = null;
        $attachmentNames = [];
        if (! empty($message['attachments'])) {
            $grant = bin2hex(random_bytes(24));
            $request->session()->put(self::ATTACHMENT_GRANT, [
                'message' => hash('sha256', $token),
                'nonce' => $grant,
                'until' => now()->addMinutes(10)->timestamp,
            ]);
            $attachmentNames = array_column($message['attachments'], 'name');
            unset($message['attachments']);
        }

        return response()->view('mail-center.confidential-read', [
            'message' => $message,
            'unavailable' => $redeeming && $message === null,
            'attachmentNames' => $attachmentNames,
            'attachmentGrant' => $grant,
            'identityEnabled' => $host === null && GoogleRecipientIdentity::configured(),
            'identityVerified' => ($proof['expires'] ?? 0) > now()->timestamp,
        ], $redeeming && $message === null ? 404 : 200);
    }

    public function download(Request $request, ConfidentialMessages $messages): Response
    {
        $host = $this->readerHost($request);
        $grant = $request->session()->get(self::ATTACHMENT_GRANT);
        $nonce = $request->post('reader_grant');
        $index = $request->post('attachment_index');
        abort_unless(is_array($grant) && $grant['until'] > now()->timestamp
            && is_string($nonce) && hash_equals($grant['nonce'], $nonce)
            && is_string($index) && preg_match('/^(?:0|[1-9][0-9]?)$/D', $index), 404);

        $file = $messages->attachment($grant['message'], (int) $index, $host);
        abort_if($file === null, 404);
        $contents = base64_decode($file['contents'], true);
        abort_if($contents === false, 404);
        SecurityAudit::record($request, 'mail.confidential.attachment_downloaded', ['message_id' => $file['messageId']]);
        $filename = str_replace(['/', '\\', "\r", "\n", '%'], '_', $file['name']);
        $fallback = preg_match('/^[ -~]+$/D', $filename) ? $filename : 'confidential-attachment';

        return response($contents, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $filename, $fallback),
        ]);
    }

    private function readerHost(Request $request): ?string
    {
        abort_unless(StandaloneModules::enabled('confidential') && $request->isSecure(), 404);
        if (rtrim((string) config('app.url'), '/') === $request->getSchemeAndHttpHost()) {
            return null;
        }

        $host = $request->getHost();
        abort_unless($request->getSchemeAndHttpHost() === 'https://'.$host
            && app(ConfidentialDomains::class)->verified($host), 404);

        return $host;
    }
}
