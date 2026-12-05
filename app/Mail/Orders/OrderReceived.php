<?php

namespace App\Mail\Orders;

use App\Actions\Orders\StoreInvoice;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Storage;

/**
 * To the customer: receipt for a placed order, with the PDF invoice.
 */
class OrderReceived extends OrderMail
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: "Order #{$this->order->order_number} sent to {$this->order->business?->name}");
    }

    public function content(): Content
    {
        $this->order->loadMissing(['items.product', 'business', 'pickupBusiness']);

        return new Content(markdown: 'emails.orders.order-received', with: [
            'order' => $this->order,
            'deadline' => self::localTime($this->order->acceptDeadline()),
            'url' => route('orders.tracking', $this->order),
        ]);
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        $path = $this->order->invoice_path;

        if (! $path || ! Storage::disk(StoreInvoice::DISK)->exists($path)) {
            return [];
        }

        return [
            Attachment::fromStorageDisk(StoreInvoice::DISK, $path)
                ->as("Invoice-{$this->order->order_number}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
