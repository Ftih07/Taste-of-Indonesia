<?php

namespace App\Mail\Orders;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * To the store owner: a paid-for order is waiting to be accepted.
 */
class NewOrderForStore extends OrderMail
{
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
            'url' => route('dashboard.orders.show', $this->order->id),
        ]);
    }
}
