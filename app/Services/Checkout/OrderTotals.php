<?php

namespace App\Services\Checkout;

/**
 * Amounts for one order, in cents.
 *
 * total = subtotal + tax + delivery fee + shipping cost + order fee
 * gross = what the card is charged so that, after the card fee, the
 *         platform receives `total`
 */
final readonly class OrderTotals
{
    public function __construct(
        public int $subtotal,
        public int $tax,
        public int $deliveryFee,
        public int $shippingCost,
        public int $orderFee,
        public int $total,
        public int $gross,
    ) {}

    /**
     * Decimal amount (AUD) for the decimal(10,2) columns and views.
     */
    public static function decimal(int $cents): float
    {
        return $cents / 100;
    }
}
