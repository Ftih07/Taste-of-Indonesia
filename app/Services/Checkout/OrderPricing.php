<?php

namespace App\Services\Checkout;

use App\Models\Business;
use App\Models\Cart;

/**
 * Shipping weight and order totals for a (re-priced) cart. Amounts are
 * computed in integer cents to avoid float drift.
 */
class OrderPricing
{
    public function weight(Cart $cart): ParcelWeight
    {
        $divisor = (float) config('marketplace.volumetric_divisor');
        $lines = [];
        $actual = $volume = $volumetric = 0.0;

        foreach ($cart->items as $item) {
            $product = $item->product;
            $quantity = $item->quantity;

            $lineActual = ((float) $product->weight / 1000) * $quantity;   // weight is stored in grams
            $lineVolume = (float) $product->volume * $quantity;            // cm³
            $lineVolumetric = $lineVolume / $divisor;

            $lines[$item->id] = ['actual_kg' => $lineActual, 'volume_cm3' => $lineVolume, 'volumetric_kg' => $lineVolumetric];

            $actual += $lineActual;
            $volume += $lineVolume;
            $volumetric += $lineVolumetric;
        }

        return new ParcelWeight($actual, $volume, $volumetric, $lines);
    }

    public function shippingCost(Business $business, ParcelWeight $weight): int
    {
        return (int) round((float) $business->price_per_kg * 100 * $weight->chargeableKg());
    }

    public function totals(Cart $cart, int $deliveryFeeCents): OrderTotals
    {
        $subtotal = (int) $cart->items->sum(fn ($item) => (int) round((float) $item->total_price * 100));
        $shippingCost = $this->shippingCost($cart->business, $this->weight($cart));
        $orderFee = (int) round((float) config('marketplace.order_fee') * 100);
        $tax = 0;

        $total = $subtotal + $tax + $deliveryFeeCents + $shippingCost + $orderFee;

        return new OrderTotals($subtotal, $tax, $deliveryFeeCents, $shippingCost, $orderFee, $total, $this->grossUp($total));
    }

    private function grossUp(int $netCents): int
    {
        $fee = config('marketplace.card_fee');
        $percent = (float) $fee['percent'] * (1 + (float) $fee['gst']);
        $fixed = (int) round((float) $fee['fixed'] * 100);

        return (int) round(($netCents + $fixed) / (1 - $percent));
    }
}
