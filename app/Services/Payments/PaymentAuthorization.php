<?php

namespace App\Services\Payments;

final readonly class PaymentAuthorization
{
    public function __construct(
        public string $id,
        public string $clientSecret,
    ) {}
}
