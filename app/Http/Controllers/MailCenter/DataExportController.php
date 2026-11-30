<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Portability\OwnerMailExport;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DataExportController
{
    public function __invoke(Request $request, OwnerMailExport $export): StreamedResponse
    {
        $owner = (int) $request->user()->getAuthIdentifier();

        return response()->streamDownload(static function () use ($owner, $export): void {
            foreach ($export->records($owner) as $record) {
                echo json_encode($record, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE)."\n";
            }
        }, 'nexvary-mail-export.ndjson', [
            'Content-Type' => 'application/x-ndjson',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
