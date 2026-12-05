<?php

namespace App\Listeners;

use App\Actions\Orders\RefundOrder;
use App\Enums\DeliveryStatus;
use App\Events\OrderStatusChanged;
use App\Helpers\NotificationHelper;
use App\Models\User;
use Throwable;

/**
 * Cancelling an order that was already charged refunds whatever is left,
 * from any path (admin panel today). If the provider refuses, the order
 * stays cancelled and the support account is told to refund by hand.
 */
class RefundCanceledOrder
{
    public function __construct(private readonly RefundOrder $refund) {}

    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order->loadMissing(['payment', 'refunds']);

        if ($event->to !== DeliveryStatus::Canceled || $order->refundableCents() === 0) {
            return;
        }

        try {
            $this->refund->handle($order, null, 'Order cancelled', User::find($event->actorId), notify: false);
        } catch (Throwable $e) {
            report($e);

            if ($support = User::supportAgent()) {
                NotificationHelper::send(
                    $support->id,
                    'Refund failed',
                    "Order #{$order->order_number} was cancelled but the automatic refund failed: {$e->getMessage()} Refund it from the admin panel.",
                    url('/admin/orders/'.$order->id),
                );
            }
        }
    }
}
