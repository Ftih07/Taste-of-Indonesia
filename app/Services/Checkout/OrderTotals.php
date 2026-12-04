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

    /**
     * Breakdown for the checkout page, in AUD.
     *
     * @return array{subtotal: float, delivery_fee: float, shipping_cost: float, service_fee: float, card_fee: float, total: float}
     */
    public function toArray(): array
    {
        return [
            'subtotal' => self::decimal($this->subtotal),
            'delivery_fee' => self::decimal($this->deliveryFee),
            'shipping_cost' => self::decimal($this->shippingCost),
            'service_fee' => self::decimal($this->orderFee),
            'card_fee' => self::decimal($this->gross - $this->total),
            'total' => self::decimal($this->gross),
        ];
    }
}
