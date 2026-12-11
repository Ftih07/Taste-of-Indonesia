<?php

namespace App\Http\Controllers;

use App\Actions\Orders\StoreInvoice;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The order's PDF invoice, for the customer who placed it, the store that
 * received it and admins (OrderPolicy::viewInvoice).
 */
class OrderInvoiceController extends Controller
{
    public function __invoke(Order $order, StoreInvoice $storeInvoice): StreamedResponse
    {
        $this->authorize('viewInvoice', $order);

        $disk = Storage::disk(StoreInvoice::DISK);
        $path = $order->invoice_path;

        if (! $path || ! $disk->exists($path)) {
            if ($path && Storage::disk('public')->exists($path)) {
                // Invoices used to be written to public storage; move this one out of it.
                $disk->put($path, (string) Storage::disk('public')->get($path));
                Storage::disk('public')->delete($path);
            } elseif (in_array($order->payment?->status, [PaymentStatus::Pending, PaymentStatus::Paid], true)) {
                $path = $storeInvoice->handle($order);
            } else {
                abort(404);
            }
        }

        return $disk->response($path, "Invoice-{$order->order_number}.pdf", [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
