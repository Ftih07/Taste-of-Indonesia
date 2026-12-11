<?php

namespace App\Actions\Orders;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Renders the order's PDF invoice onto the private disk. Invoices hold the
 * customer's name and address, so they are only served through
 * OrderInvoiceController, never from public storage.
 */
class StoreInvoice
{
    public const DISK = 'local';

    public function handle(Order $order): string
    {
        $order->loadMissing(['items.product', 'business', 'user', 'payment']);

        $path = self::pathFor($order);
        Storage::disk(self::DISK)->put($path, Pdf::loadView('orders.invoice', compact('order'))->output());

        $order->update(['invoice_path' => $path]);

        return $path;
    }

    public static function pathFor(Order $order): string
    {
        return "invoices/Invoice-{$order->order_number}.pdf";
    }
}
