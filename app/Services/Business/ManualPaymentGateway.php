<?php

declare(strict_types=1);

namespace App\Services\Business;

use App\Models\BusinessOrder;

/**
 * Default payment gateway — manual quotation and admin-recorded payment.
 * Used until a live payment provider is configured and approved.
 */
final class ManualPaymentGateway implements PaymentGateway
{
    public function createSession(BusinessOrder $order): array
    {
        return [
            'method' => 'manual',
            'instructions' => 'Payment will be arranged by Nexvary. We will contact you with payment details after reviewing your order.',
            'order_reference' => $order->reference,
        ];
    }

    public function handleWebhook(array $payload, string $signature): void
    {
        // Manual gateway has no webhook. Owner records payment in admin panel.
    }

    public function supports(BusinessOrder $order): bool
    {
        return true;
    }
}
