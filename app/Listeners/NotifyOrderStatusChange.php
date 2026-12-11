<?php

namespace App\Listeners;

use App\Enums\DeliveryStatus;
use App\Events\OrderStatusChanged;
use App\Helpers\NotificationHelper;
use App\Mail\Orders\DeliveryAssigned;
use App\Mail\Orders\OrderStatusUpdated;
use App\Mail\Orders\PickupAtYourStore;
use App\Services\ChatService;
use Illuminate\Support\Facades\Mail;

/**
 * Tells the customer (and the assigned delivery partner) that an order
 * moved, by in-app notification and a system chat message, plus an email
 * for the steps in OrderStatusUpdated::STATUSES and for a new courier job. Replaces the
 * hand-written messages that the seller dashboard and the admin panel
 * each sent with different wording.
 */
class NotifyOrderStatusChange
{
    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order;
        $text = self::message($event->to, $order->order_number);

        NotificationHelper::send($order->user_id, self::title($event->to), $text, route('orders.index'));

        $sellerId = $order->business?->user_id;
        $actorIsSeller = $sellerId !== null && $event->actorId === $sellerId;

        // Sellers talk to their customer in the business chat; anything else
        // (admin, partner, payment webhook) comes from the support account.
        $chat = $actorIsSeller
            ? ChatService::between($order->user_id, $sellerId, $order->business_id)
            : ChatService::withSupport($order->user_id, $order->business_id);

        if ($chat) {
            $senderId = $actorIsSeller ? $sellerId : ($chat->user_one_id === $order->user_id ? $chat->user_two_id : $chat->user_one_id);
            ChatService::sendMessage($chat->id, $senderId, $text, 'system');
        }

        if ($order->partner_id && $order->partner_id !== $event->actorId) {
            NotificationHelper::send($order->partner_id, 'Order update', $text, route('partner.orders.show', $order->id));
        }

        if ($order->user && in_array($event->to, OrderStatusUpdated::STATUSES, true)) {
            Mail::to($order->user)->queue(new OrderStatusUpdated($order, $event->to));
        }

        if ($event->to === DeliveryStatus::Assigned && $order->partner) {
            Mail::to($order->partner)->queue(new DeliveryAssigned($order));
        }

        $this->notifyPickupHost($event);
    }

    /**
     * A virtual store's pickup order is collected at another (physical) store:
     * that store hears when it is coming, when it is called off, and the
     * virtual store hears when it was handed over.
     */
    private function notifyPickupHost(OrderStatusChanged $event): void
    {
        $order = $event->order;

        if ($order->delivery_option !== 'pickup' || $order->pickup_business_id === null) {
            return;
        }

        $order->loadMissing('business', 'pickupBusiness.user');
        $host = $order->pickupBusiness?->user;
        $from = $order->business->name ?? 'a partner store';

        if ($host && $event->to === DeliveryStatus::Confirmed) {
            NotificationHelper::send($host->id, 'Pickup coming to your store', "Order #{$order->order_number} from {$from} will be collected at your store.", route('dashboard.pickups'));
            Mail::to($host)->queue(new PickupAtYourStore($order));
        }

        if ($host && $event->to === DeliveryStatus::Canceled && $event->from === DeliveryStatus::Confirmed) {
            NotificationHelper::send($host->id, 'Pickup cancelled', "Order #{$order->order_number} from {$from} was cancelled: don't hand it over.", route('dashboard.pickups'));
        }

        $owner = $order->business?->user_id;
        if ($event->to === DeliveryStatus::Delivered && $owner && $owner !== $event->actorId) {
            NotificationHelper::send($owner, 'Order collected', "Order #{$order->order_number} was collected at {$order->pickupBusiness?->name}.", route('dashboard.orders.show', $order->id));
        }
    }

    public static function title(DeliveryStatus $status): string
    {
        return match ($status) {
            DeliveryStatus::Confirmed => 'Order confirmed',
            DeliveryStatus::Canceled => 'Order cancelled',
            DeliveryStatus::Delivered => 'Order delivered',
            default => 'Order update',
        };
    }

    public static function message(DeliveryStatus $status, string $orderNumber): string
    {
        return match ($status) {
            DeliveryStatus::Waiting => "Order #{$orderNumber} is waiting for the store to confirm it.",
            DeliveryStatus::Confirmed => "Order #{$orderNumber} is confirmed and the store is preparing it.",
            DeliveryStatus::Assigned => "Order #{$orderNumber} has been handed to a delivery partner.",
            DeliveryStatus::OnDelivery => "Order #{$orderNumber} is on its way.",
            DeliveryStatus::Delivered => "Order #{$orderNumber} has been delivered. Enjoy, and let us know how it was!",
            DeliveryStatus::Canceled => "Order #{$orderNumber} was cancelled. Any payment is refunded or released back to your card.",
        };
    }
}
