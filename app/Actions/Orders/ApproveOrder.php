<?php

namespace App\Actions\Orders;

use App\Enums\DeliveryStatus;
use App\Enums\FulfilledBy;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Seller/admin accepts an order: reserve stock, capture the authorised
 * payment, mark it paid and confirmed.
 *
 * Who delivers follows from the store: a store with a delivery partner hands
 * its delivery orders to that partner straight away (confirmed → assigned);
 * any other store delivers them itself. Pickup orders have no deliverer.
 */
class ApproveOrder
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    /**
     * @throws OrderStateException|ValidationException
     */
    public function handle(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::with('items', 'payment', 'business.partner')->lockForUpdate()->findOrFail($order->id);

            if ($order->payment?->status !== PaymentStatus::Pending || $order->delivery_status !== DeliveryStatus::Waiting) {
                throw new OrderStateException('This order cannot be approved in its current state.');
            }

            $quantities = $order->items->groupBy('product_id')->map->sum('quantity');
            $products = Product::whereIn('id', $quantities->keys())->lockForUpdate()->get()->keyBy('id');

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if (! $product || $product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'stock' => "Product {$product?->name} has only {$product?->stock} left, not enough for this order.",
                    ]);
                }
            }

            // Capture last: if it fails, nothing above is committed.
            $this->gateway->capture((string) $order->payment->transaction_id);

            foreach ($quantities as $productId => $quantity) {
                $products->get($productId)->decrement('stock', $quantity);
            }

            $partner = $order->delivery_option === 'delivery' ? $order->business?->partner : null;
            $partner = $partner?->hasRole('partner') ? $partner : null;

            $order->payment->update(['status' => PaymentStatus::Paid->value]);
            $order->update([
                'delivery_status' => DeliveryStatus::Confirmed->value,
                'fulfilled_by' => match (true) {
                    $order->delivery_option !== 'delivery' => null,
                    $partner !== null => FulfilledBy::Courier->value,
                    default => FulfilledBy::Seller->value,
                },
            ]);

            // Two saves, so the customer hears "accepted" and then "handed to a
            // delivery partner", and the partner gets the new job (NotifyOrderStatusChange).
            if ($partner) {
                $order->update([
                    'partner_id' => $partner->id,
                    'delivery_status' => DeliveryStatus::Assigned->value,
                ]);
            }
        });
    }
}
