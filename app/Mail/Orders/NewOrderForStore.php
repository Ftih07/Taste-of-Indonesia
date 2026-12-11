<?php

namespace App\Mail\Orders;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * To the store owner (or, for an admin-managed store, to each admin): a
 * paid-for order is waiting to be accepted.
 */
class NewOrderForStore extends OrderMail
{
    public function __construct(Order $order, public bool $forAdmin = false)
    {
        parent::__construct($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "New order #{$this->order->order_number} to accept");
    }

    public function content(): Content
    {
        $this->order->loadMissing(['items.product', 'user', 'business']);

        return new Content(markdown: 'emails.orders.new-order-for-store', with: [
            'order' => $this->order,
            'deadline' => self::localTime($this->order->acceptDeadline()),
            'url' => $this->forAdmin
                ? OrderResource::getUrl('view', ['record' => $this->order], panel: 'admin')
                : route('dashboard.orders.show', $this->order->id),
            'forAdmin' => $this->forAdmin,
        ]);
    }
}
