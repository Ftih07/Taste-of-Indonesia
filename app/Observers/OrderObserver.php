<?php

namespace App\Observers;

use App\Events\OrderStatusChanged;
use App\Models\Order;

class OrderObserver
{
    public function updated(Order $order): void
    {
        if (! $order->wasChanged('delivery_status')) {
            return;
        }

        $to = $order->delivery_status;

        if ($to === null) {
            return;
        }

        OrderStatusChanged::dispatch(
            $order,
            $order->getOriginal('delivery_status'),
            $to,
            auth()->id(),
        );
    }
}
