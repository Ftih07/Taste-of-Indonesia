<?php

namespace App\Mail\Orders;

use App\Enums\DeliveryStatus;
use App\Models\Order;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * To the customer when an order reaches a step worth an email: accepted,
 * on its way, delivered/collected or cancelled.
 */
class OrderStatusUpdated extends OrderMail
{
    /** Statuses that send this email; the rest only notify in the app. */
    public const STATUSES = [
        DeliveryStatus::Confirmed,
        DeliveryStatus::OnDelivery,
        DeliveryStatus::Delivered,
        DeliveryStatus::Canceled,
    ];

    public function __construct(Order $order, public DeliveryStatus $status)
    {
        parent::__construct($order);
    }

    public function envelope(): Envelope
    {
        $number = $this->order->order_number;
        $store = $this->order->business->name ?? 'The store';

        return new Envelope(subject: match ($this->status) {
            DeliveryStatus::Confirmed => "{$store} accepted order #{$number}",
            DeliveryStatus::OnDelivery => "Order #{$number} is on its way",
            DeliveryStatus::Delivered => $this->order->delivery_option === 'pickup' ? "Order #{$number} collected" : "Order #{$number} delivered",
            DeliveryStatus::Canceled => "Order #{$number} was cancelled",
            default => "Update on order #{$number}",
        });
    }

    public function content(): Content
    {
        $this->order->loadMissing(['business', 'pickupBusiness', 'payment', 'refunds']);

        return new Content(markdown: 'emails.orders.status-updated', with: [
            'order' => $this->order,
            'status' => $this->status,
            'pickup' => $this->order->delivery_option === 'pickup',
            'url' => route('orders.tracking', $this->order),
        ]);
    }
}
