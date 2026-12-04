<?php

namespace App\Services\Payments;

final readonly class WebhookEvent
{
    public function __construct(
        public string $type,
        public ?string $paymentId,
    ) {}
}
