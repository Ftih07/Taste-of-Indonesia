<?php

namespace App\Services\Checkout;

/**
 * Where an order goes and what delivery costs. Money in cents.
 */
final readonly class ShippingQuote
{
    public function __construct(
        public string $option,
        public int $deliveryFeeCents,
        public float $distanceKm,
        public ?string $address,
        public ?float $lat,
        public ?float $lng,
        public ?int $pickupBusinessId = null,
    ) {}
}
