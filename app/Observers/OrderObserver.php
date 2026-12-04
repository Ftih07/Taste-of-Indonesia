<?php

namespace App\Observers;

use App\Enums\DeliveryStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;

class OrderObserver
{
    public function updated(Order $order): void
    {
        if (! $order->wasChanged('delivery_status')) {
            return;
        }

        $to = DeliveryStatus::tryFrom((string) $order->delivery_status);

        if ($to === null) {
            return;
        }

        OrderStatusChanged::dispatch(
            $order,
            DeliveryStatus::tryFrom((string) $order->getOriginal('delivery_status')),
            $to,
            auth()->id(),
        );
    }
}
