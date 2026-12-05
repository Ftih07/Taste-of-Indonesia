<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Helpers\NotificationHelper;
use App\Mail\Orders\NewOrderForStore;
use App\Mail\Orders\OrderReceived;
use Illuminate\Support\Facades\Mail;

/**
 * A paid-for order arrived: tell the store (in the app and by email, since
 * it has accept_within_hours to respond) and send the customer a receipt.
 */
class NotifyNewOrder
{
    public function handle(OrderPlaced $event): void
    {
        $order = $event->order->loadMissing(['business.user', 'user']);
        $seller = $order->business?->user;

        if ($seller) {
            NotificationHelper::send(
                $seller->id,
                'New order',
                "Order #{$order->order_number} is waiting for you to accept it.",
                route('dashboard.orders.show', $order->id),
            );
            Mail::to($seller)->queue(new NewOrderForStore($order));
        }

        if ($order->user) {
            Mail::to($order->user)->queue(new OrderReceived($order));
        }
    }
}
