<?php

namespace App\Services\Checkout;

use App\Enums\ShippingType;
use App\Models\Business;
use Illuminate\Validation\ValidationException;

/**
 * Delivery fee and destination for an order. Used by both the live preview
 * (POST /shipping/calculate) and checkout, so the customer is charged what
 * they were shown.
 */
class ShippingCalculator
{
    public function __construct(private readonly DistanceMatrix $distances) {}

    /**
     * @throws ValidationException
     */
    public function quote(
        Business $business,
        string $option,
        ?float $lat = null,
        ?float $lng = null,
        ?string $address = null,
        ?int $pickupBusinessId = null,
    ): ShippingQuote {
        return $option === 'pickup'
            ? $this->pickup($business, $pickupBusinessId)
            : $this->delivery($business, $lat, $lng, $address);
    }

    private function pickup(Business $business, ?int $pickupBusinessId): ShippingQuote
    {
        if (! $business->supports_pickup) {
            $this->fail('delivery_option', 'Pickup is not available for this business.');
        }

        $location = $business;

        if ($business->is_virtual) {
            // Virtual stores hand orders over at one of their linked physical locations.
            $location = $business->pickupLocations()->find($pickupBusinessId)
                ?? $this->fail('pickup_business_id', 'Choose one of the pickup locations for this store.');
        }

        return new ShippingQuote(
            option: 'pickup',
            deliveryFeeCents: 0,
            distanceKm: 0,
            address: $location->address,
            lat: $location->latitude !== null ? (float) $location->latitude : null,
            lng: $location->longitude !== null ? (float) $location->longitude : null,
            pickupBusinessId: $business->is_virtual ? $location->id : null,
        );
    }

    private function delivery(Business $business, ?float $lat, ?float $lng, ?string $address): ShippingQuote
    {
        if (! $business->supports_delivery) {
            $this->fail('delivery_option', 'Delivery is not available for this business.');
        }

        if ($lat === null || $lng === null) {
            $this->fail('shipping_address', 'Choose a delivery location on the map.');
        }

        if ($business->is_virtual) {
            return new ShippingQuote('delivery', self::cents($business->flat_rate), 0, $address ?? 'Virtual Store', $lat, $lng);
        }

        try {
            $distance = $this->distances->kilometres((float) $business->latitude, (float) $business->longitude, $lat, $lng);
        } catch (DistanceUnavailable) {
            $this->fail('shipping_address', 'Unable to calculate the delivery distance. Please try again.');
        }

        return new ShippingQuote('delivery', $this->deliveryFee($business, $distance), $distance, $address, $lat, $lng);
    }

    private function deliveryFee(Business $business, float $distanceKm): int
    {
        $units = (int) ceil($distanceKm / max((float) $business->per_km_unit, 0.01));
        $perKm = self::cents($business->per_km_rate) * $units;

        return match ($business->shipping_type ?? ShippingType::Flat) {
            ShippingType::Flat => self::cents($business->flat_rate),
            ShippingType::PerKm => $perKm,
            ShippingType::FlatPlusPerKm => self::cents($business->flat_rate) + $perKm,
        };
    }

    private static function cents(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
