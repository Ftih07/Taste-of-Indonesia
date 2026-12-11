<?php

namespace App\Mail\Orders;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * To the courier an admin assigned the order to.
 */
class DeliveryAssigned extends OrderMail
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: "New delivery: order #{$this->order->order_number}");
    }

    public function content(): Content
    {
        $this->order->loadMissing(['business', 'pickupBusiness', 'user', 'items']);

        return new Content(markdown: 'emails.orders.delivery-assigned', with: [
            'order' => $this->order,
            'store' => $this->order->pickupBusiness ?? $this->order->business,
            'url' => route('partner.orders.show', $this->order->id),
        ]);
    }
}
