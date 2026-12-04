<?php

namespace App\Actions\Orders;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Seller/admin accepts an order: reserve stock, capture the authorised
 * payment, mark it paid and confirmed.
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
            $order = Order::with('items', 'payment')->lockForUpdate()->findOrFail($order->id);

            if ($order->payment?->status !== PaymentStatus::Pending->value || $order->delivery_status !== DeliveryStatus::Waiting->value) {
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

            $order->payment->update(['status' => PaymentStatus::Paid->value]);
            $order->update(['delivery_status' => DeliveryStatus::Confirmed->value]);
        });
    }
}
