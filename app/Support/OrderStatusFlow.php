<?php

namespace App\Support;

use App\Enums\DeliveryStatus;
use App\Enums\FulfilledBy;
use App\Enums\PaymentStatus;
use App\Models\Order;

/**
 * Who may move an accepted order to which delivery status.
 *
 *   pickup:            seller   confirmed → delivered (collected)
 *   seller delivers:   seller   confirmed → on_delivery → delivered
 *   platform courier:  admin    confirmed → assigned (by assigning a partner)
 *                      partner  assigned → on_delivery → delivered
 *
 * Admins can still set any status from the panel.
 */
class OrderStatusFlow
{
    /**
     * @return list<DeliveryStatus>
     */
    public static function forSeller(Order $order): array
    {
        if (! self::isAccepted($order) || self::isCourierOrder($order)) {
            return [];
        }

        return match (DeliveryStatus::tryFrom((string) $order->delivery_status)) {
            DeliveryStatus::Confirmed => $order->delivery_option === 'pickup'
                ? [DeliveryStatus::Delivered]
                : [DeliveryStatus::OnDelivery, DeliveryStatus::Delivered],
            DeliveryStatus::OnDelivery => [DeliveryStatus::Delivered],
            default => [],
        };
    }

    /**
     * @return list<DeliveryStatus>
     */
    public static function forPartner(Order $order): array
    {
        if (! self::isAccepted($order) || ! self::isCourierOrder($order) || $order->partner_id === null) {
            return [];
        }

        return match (DeliveryStatus::tryFrom((string) $order->delivery_status)) {
            DeliveryStatus::Assigned => [DeliveryStatus::OnDelivery],
            DeliveryStatus::OnDelivery => [DeliveryStatus::Delivered],
            default => [],
        };
    }

    /**
     * The steps the customer sees on the tracking page for this order.
     *
     * @return list<DeliveryStatus>
     */
    public static function timeline(Order $order): array
    {
        if ($order->delivery_option === 'pickup') {
            return [DeliveryStatus::Waiting, DeliveryStatus::Confirmed, DeliveryStatus::Delivered];
        }

        return array_values(array_filter([
            DeliveryStatus::Waiting,
            DeliveryStatus::Confirmed,
            self::isCourierOrder($order) ? DeliveryStatus::Assigned : null,
            DeliveryStatus::OnDelivery,
            DeliveryStatus::Delivered,
        ]));
    }

    /**
     * @param  list<DeliveryStatus>  $statuses
     * @return list<string>
     */
    public static function values(array $statuses): array
    {
        return array_map(fn (DeliveryStatus $status) => $status->value, $statuses);
    }

    public static function isCourierOrder(Order $order): bool
    {
        return $order->fulfilled_by === FulfilledBy::Courier->value;
    }

    /**
     * Waiting for an admin to assign a courier.
     */
    public static function needsCourier(Order $order): bool
    {
        return self::isCourierOrder($order)
            && $order->partner_id === null
            && $order->delivery_status === DeliveryStatus::Confirmed->value;
    }

    private static function isAccepted(Order $order): bool
    {
        return $order->payment?->status === PaymentStatus::Paid->value;
    }
}
