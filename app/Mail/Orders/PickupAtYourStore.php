<?php

namespace App\Mail\Orders;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * To the owner of the physical store a virtual store's order will be
 * collected from: the order was accepted and the customer is coming.
 */
class PickupAtYourStore extends OrderMail
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: "Order #{$this->order->order_number} will be collected at your store");
    }

    public function content(): Content
    {
        $this->order->loadMissing(['business', 'pickupBusiness', 'user', 'items']);

        return new Content(markdown: 'emails.orders.pickup-at-your-store', with: [
            'order' => $this->order,
            'url' => route('dashboard.pickups'),
        ]);
    }
}
