<?php

declare(strict_types=1);

namespace App\Services\Business;

use App\Models\BusinessDocument;
use App\Models\BusinessMessage;
use App\Models\BusinessOrder;
use App\Models\BusinessOrderItem;
use App\Models\BusinessOrderStatus;
use App\Models\BusinessService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class OrderManager
{
    private const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'text/plain',
    ];

    private const MAX_FILE_BYTES = 10485760; // 10 MB

    public function createDraft(array $data, ?int $userId = null): BusinessOrder
    {
        return DB::transaction(function () use ($data, $userId): BusinessOrder {
            $order = BusinessOrder::create([
                'reference' => BusinessOrder::generateReference(),
                'user_id' => $userId,
                'status' => 'draft',
                'currency' => 'USD',
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_country' => $data['customer_country'] ?? null,
                'preferred_language' => $data['preferred_language'] ?? 'en',
                'customer_type' => $data['customer_type'] ?? 'individual',
                'company_name_preferred' => $data['company_name_preferred'] ?? null,
                'company_name_alt1' => $data['company_name_alt1'] ?? null,
                'company_name_alt2' => $data['company_name_alt2'] ?? null,
                'entity_type' => $data['entity_type'] ?? null,
                'business_activity' => $data['business_activity'] ?? null,
                'company_already_formed' => $data['company_already_formed'] ?? false,
                'desired_domain' => $data['desired_domain'] ?? null,
                'domain_already_owned' => $data['domain_already_owned'] ?? false,
                'hosting_already_owned' => $data['hosting_already_owned'] ?? false,
                'website_language' => $data['website_language'] ?? null,
                'siteos_package' => $data['siteos_package'] ?? null,
                'bundle_id' => $data['bundle_id'] ?? null,
                'metadata' => $data['metadata'] ?? null,
            ]);

            $services = BusinessService::whereIn('id', $data['service_ids'] ?? [])->get();
            $servicesTotal = 0.0;
            $thirdPartyTotal = 0.0;

            foreach ($services as $service) {
                $servicesTotal += (float) ($service->price_usd ?? 0);
                $thirdPartyTotal += (float) ($service->third_party_fee_usd ?? 0);
                BusinessOrderItem::create([
                    'order_id' => $order->id,
                    'service_id' => $service->id,
                    'service_snapshot_name' => $service->name_en,
                    'quoted_price_usd' => $service->price_usd,
                    'quoted_third_party_fee_usd' => $service->third_party_fee_usd,
                    'fulfillment_status' => 'pending',
                ]);
            }

            $order->update([
                'quoted_services_total' => $servicesTotal,
                'quoted_third_party_fees' => $thirdPartyTotal,
                'quoted_grand_total' => $servicesTotal + $thirdPartyTotal,
            ]);

            return $order;
        });
    }

    public function submit(BusinessOrder $order): BusinessOrder
    {
        if ($order->status !== 'draft') {
            throw new RuntimeException('Order is not in draft status.');
        }

        return DB::transaction(function () use ($order): BusinessOrder {
            $order->update(['status' => 'awaiting_review', 'submitted_at' => now()]);
            BusinessOrderStatus::create([
                'order_id' => $order->id,
                'status' => 'awaiting_review',
                'previous_status' => 'draft',
                'note' => 'Order submitted by customer.',
                'changed_by' => $order->customer_email,
                'notify_customer' => true,
            ]);

            return $order->fresh();
        });
    }

    public function transitionStatus(
        BusinessOrder $order,
        string $newStatus,
        string $note,
        string $changedBy,
        bool $notifyCustomer = false,
    ): BusinessOrder {
        if (! in_array($newStatus, BusinessOrder::STATUSES, true)) {
            throw new RuntimeException('Invalid order status provided.');
        }

        return DB::transaction(function () use ($order, $newStatus, $note, $changedBy, $notifyCustomer): BusinessOrder {
            $previous = $order->status;
            $order->update(['status' => $newStatus]);
            BusinessOrderStatus::create([
                'order_id' => $order->id,
                'status' => $newStatus,
                'previous_status' => $previous,
                'note' => $note,
                'changed_by' => $changedBy,
                'notify_customer' => $notifyCustomer,
            ]);

            return $order->fresh();
        });
    }

    public function attachDocument(
        BusinessOrder $order,
        UploadedFile $file,
        string $label,
        string $direction,
        string $uploadedBy,
    ): BusinessDocument {
        if (! in_array($file->getMimeType(), self::ALLOWED_MIME_TYPES, true)) {
            throw new RuntimeException('File type is not permitted for order documents.');
        }
        if ($file->getSize() > self::MAX_FILE_BYTES) {
            throw new RuntimeException('File exceeds the maximum allowed size of 10 MB.');
        }

        $path = Storage::disk('private')->putFile(
            'business-orders/'.$order->reference.'/documents',
            $file
        );

        if ($path === false) {
            throw new RuntimeException('Failed to store document.');
        }

        return BusinessDocument::create([
            'order_id' => $order->id,
            'label' => $label,
            'filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'storage_path' => $path,
            'sha256' => hash_file('sha256', Storage::disk('private')->path($path)),
            'direction' => $direction,
            'uploaded_by' => $uploadedBy,
            'verified' => false,
        ]);
    }

    public function addMessage(BusinessOrder $order, string $from, string $body, string $authorLabel): BusinessMessage
    {
        return BusinessMessage::create([
            'order_id' => $order->id,
            'from' => $from,
            'author_label' => $authorLabel,
            'body' => strip_tags(trim($body)),
            'read_by_customer' => $from === 'nexvary',
            'read_by_admin' => $from === 'customer',
        ]);
    }
}
