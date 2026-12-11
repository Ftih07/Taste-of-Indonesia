<?php

namespace App\Services\Payments;

final readonly class WebhookEvent
{
    public function __construct(
        public string $type,
        public ?string $paymentId,
        /** Total refunded on the charge so far, in cents (charge.refunded only). */
        public ?int $amountRefunded = null,
    ) {}
}
