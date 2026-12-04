<?php

namespace App\Listeners;

use App\Enums\DeliveryStatus;
use App\Events\OrderStatusChanged;
use App\Helpers\NotificationHelper;
use App\Services\ChatService;

/**
 * Tells the customer (and the assigned delivery partner) that an order
 * moved, by in-app notification and a system chat message. Replaces the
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
            DeliveryStatus::Canceled => "Order #{$orderNumber} was cancelled. If your card was charged, the hold has been released.",
        };
    }
}
