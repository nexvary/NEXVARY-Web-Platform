<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

final class InboxAttachmentResponse
{
    public static function make(array $file): Response
    {
        $fallback = preg_match('/^[ -~]+$/D', $file['name']) ? $file['name'] : 'attachment.'.$file['extension'];

        return response($file['contents'], 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $file['name'], $fallback),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
