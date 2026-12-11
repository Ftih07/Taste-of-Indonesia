<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Filament\Resources\OrderResource;
use App\Helpers\NotificationHelper;
use App\Mail\Orders\NewOrderForStore;
use App\Mail\Orders\OrderReceived;
use App\Models\User;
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

        // Admin-managed stores (usually without an owner) are accepted in the admin panel.
        if ($order->business?->managed_by_admin) {
            foreach (User::admins()->reject(fn (User $admin) => $admin->id === $seller?->id) as $admin) {
                NotificationHelper::send(
                    $admin->id,
                    'New order for '.$order->business->name,
                    "Order #{$order->order_number} is waiting to be accepted (admin-managed store).",
                    OrderResource::getUrl('view', ['record' => $order], panel: 'admin'),
                );
                Mail::to($admin)->queue(new NewOrderForStore($order, forAdmin: true));
            }
        }

        if ($order->user) {
            Mail::to($order->user)->queue(new OrderReceived($order));
        }
    }
}
