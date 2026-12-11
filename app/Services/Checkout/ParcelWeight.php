<?php

namespace App\Services\Checkout;

/**
 * Weight of a cart for shipping. The courier charges the larger of the
 * actual and the volumetric weight.
 */
final readonly class ParcelWeight
{
    /**
     * @param  array<int, array{actual_kg: float, volume_cm3: float, volumetric_kg: float}>  $lines  keyed by cart item id
     */
    public function __construct(
        public float $actualKg,
        public float $volumeCm3,
        public float $volumetricKg,
        public array $lines,
    ) {}

    public function chargeableKg(): float
    {
        return max($this->actualKg, $this->volumetricKg);
    }
}
