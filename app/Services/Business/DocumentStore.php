<?php

declare(strict_types=1);

namespace App\Services\Business;

use App\Models\BusinessDocument;
use App\Models\BusinessOrder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DocumentStore
{
    public function secureDownload(BusinessDocument $document, BusinessOrder $order): StreamedResponse
    {
        abort_unless($document->order_id === $order->id, 403);
        abort_unless(Storage::disk('private')->exists($document->storage_path), 404);

        return Storage::disk('private')->download(
            $document->storage_path,
            $document->filename,
            ['Content-Type' => $document->mime_type]
        );
    }

    public function delete(BusinessDocument $document): void
    {
        if (Storage::disk('private')->exists($document->storage_path)) {
            Storage::disk('private')->delete($document->storage_path);
        }
        $document->delete();
    }
}
