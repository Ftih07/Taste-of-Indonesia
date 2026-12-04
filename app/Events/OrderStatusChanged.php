<?php

namespace App\Events;

use App\Enums\DeliveryStatus;
use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * An order's delivery status was saved with a new value, from any path:
 * seller dashboard, admin panel, payment actions or the webhook.
 */
class OrderStatusChanged
{
    use Dispatchable;

    public function __construct(
        public readonly Order $order,
        public readonly ?DeliveryStatus $from,
        public readonly DeliveryStatus $to,
        public readonly ?int $actorId,
    ) {}
}
