<?php

namespace App\Services\Payments;

/**
 * Card payments are authorised at checkout and captured only when the
 * seller accepts the order (manual capture).
 */
interface PaymentGateway
{
    /**
     * @param  array<string, scalar|null>  $metadata
     */
    public function authorize(int $amountInCents, string $currency, array $metadata): PaymentAuthorization;

    /**
     * Provider status, e.g. "requires_payment_method", "requires_capture", "succeeded", "canceled".
     */
    public function status(string $paymentId): string;

    public function capture(string $paymentId): void;

    public function cancel(string $paymentId): void;

    /**
     * Return money from a captured payment. The idempotency key makes a
     * retried request refund only once. Returns the provider's refund id.
     */
    public function refund(string $paymentId, int $amountInCents, string $idempotencyKey): string;

    /**
     * Verify a webhook signature and return the event.
     *
     * @throws InvalidWebhook
     */
    public function parseWebhook(string $payload, string $signature): WebhookEvent;
}
