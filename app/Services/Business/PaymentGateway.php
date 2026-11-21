<?php

declare(strict_types=1);

namespace App\Services\Business;

use App\Models\BusinessOrder;

/**
 * Payment provider abstraction for NEXVARY Business Launch.
 *
 * IMPORTANT: No live payment processing is configured. This interface defines
 * the contract for future integration. Each service category may require a
 * separate provider:
 *   - Software licenses (SiteOS): consider Paddle after reviewing eligibility.
 *   - Professional services (formation, EIN assistance): requires a payment
 *     provider that permits professional/administrative services. Confirm
 *     eligibility and obtain written approval before activating.
 *   - Government filing fees: wire transfer or bank payment only; never
 *     processed through a standard card gateway on behalf of the customer.
 *
 * Until a provider is approved, all orders use the manual quotation workflow:
 * the owner reviews, approves, and records payment manually in the admin panel.
 */
interface PaymentGateway
{
    /**
     * Create a payment session for an approved order.
     * Returns a redirect URL or payment data for the customer.
     */
    public function createSession(BusinessOrder $order): array;

    /**
     * Handle a verified webhook from the payment provider.
     * Must be idempotent — calling twice must not fulfill twice.
     */
    public function handleWebhook(array $payload, string $signature): void;

    /**
     * Whether this provider is configured and eligible for the order.
     */
    public function supports(BusinessOrder $order): bool;
}
