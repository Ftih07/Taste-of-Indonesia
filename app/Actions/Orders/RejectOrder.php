<?php

namespace App\Actions\Orders;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Payments\PaymentGateway;

/**
 * Seller/admin declines an order: release the card authorisation.
 */
class RejectOrder
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly MarkOrderPaymentCanceled $markCanceled,
    ) {}

    /**
     * @throws OrderStateException
     */
    public function handle(Order $order): void
    {
        if ($order->payment?->status !== PaymentStatus::Pending->value) {
            throw new OrderStateException('This order cannot be rejected in its current state.');
        }

        $this->gateway->cancel((string) $order->payment->transaction_id);
        $this->markCanceled->handle($order);
    }
}
