<?php

namespace App\Mail\Orders;

use App\Models\Order;
use App\Models\Refund;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * To the customer when money is refunded on a charged order (not sent for
 * the automatic refund of a cancelled order: the cancellation email says so).
 */
class OrderRefunded extends OrderMail
{
    public function __construct(Order $order, public Refund $refund)
    {
        parent::__construct($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Refund for order #{$this->order->order_number}");
    }

    public function content(): Content
    {
        $this->order->loadMissing(['business', 'payment', 'refunds']);

        return new Content(markdown: 'emails.orders.refunded', with: [
            'order' => $this->order,
            'refund' => $this->refund,
            'full' => $this->order->isFullyRefunded(),
            'url' => route('orders.tracking', $this->order->id),
        ]);
    }
}
