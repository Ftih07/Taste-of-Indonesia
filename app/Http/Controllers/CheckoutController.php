<?php

namespace App\Http\Controllers;

use App\Actions\Orders\ConfirmOrderPayment;
use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Models\Business;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductOption;
use App\Services\Cart\CartPricingService;
use App\Services\Checkout\OrderPricing;
use App\Services\Checkout\OrderTotals;
use App\Services\Checkout\ShippingCalculator;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function showCheckout($businessId, OrderPricing $pricing)
    {
        $cart = Cart::where('user_id', Auth::id())
            ->where('business_id', $businessId)
            ->with('items.product', 'business')
            ->firstOrFail();

        $this->repriceCart($cart);

        $maxDistances = $cart->items->mapWithKeys(fn ($item) => [
            $item->product_id => [
                'name' => $item->product->name,
                'max_distance' => $item->product->max_distance,
            ],
        ]);

        $weight = $pricing->weight($cart);
        $shippingCost = OrderTotals::decimal($pricing->shippingCost($cart->business, $weight));
        $subtotal = (float) $cart->items->sum('total_price');

        return view('checkout', [
            'cart' => $cart,
            'user' => Auth::user(),
            'business' => $cart->business,
            'maxDistances' => $maxDistances,
            'totalWeight' => $weight->actualKg,
            'totalVolume' => $weight->volumeCm3,
            'chargeableWeight' => $weight->chargeableKg(),
            'shippingCost' => $shippingCost,
            'totalPrice' => $subtotal + $shippingCost,
        ]);
    }

    /**
     * Live delivery-fee preview for the checkout map (JSON).
     */
    public function calculateShipping(Request $request, ShippingCalculator $shipping)
    {
        $request->validate([
            'business_id' => 'required|exists:businesses,id',
            'shipping_lat' => 'required|numeric|between:-90,90',
            'shipping_lng' => 'required|numeric|between:-180,180',
            'delivery_option' => 'required|in:pickup,delivery',
        ]);

        try {
            $quote = $shipping->quote(
                Business::findOrFail($request->integer('business_id')),
                $request->string('delivery_option')->value(),
                (float) $request->input('shipping_lat'),
                (float) $request->input('shipping_lng'),
            );
        } catch (ValidationException $e) {
            // The checkout page script reads { error } on failure.
            return response()->json(['error' => collect($e->errors())->flatten()->first()], 422);
        }

        return response()->json([
            'distance_km' => round($quote->distanceKm, 2),
            'delivery_fee' => OrderTotals::decimal($quote->deliveryFeeCents),
        ]);
    }

    public function checkout(Request $request, ShippingCalculator $shipping, OrderPricing $pricing, PaymentGateway $gateway)
    {
        $request->validate([
            'shipping_address' => 'required_if:delivery_option,delivery|string|nullable|max:500',
            'shipping_lat' => 'required_if:delivery_option,delivery|numeric|nullable|between:-90,90',
            'shipping_lng' => 'required_if:delivery_option,delivery|numeric|nullable|between:-180,180',
            'delivery_note' => 'nullable|string|max:1000',
            'business_id' => 'required|exists:businesses,id',
            'delivery_option' => 'required|string|in:pickup,delivery',
            'pickup_business_id' => 'nullable|integer',
        ]);

        $cart = Cart::where('user_id', Auth::id())
            ->where('business_id', $request->integer('business_id'))
            ->with('items.product', 'business')
            ->firstOrFail();

        $this->repriceCart($cart);
        $business = $cart->business;

        $quote = $shipping->quote(
            $business,
            $request->string('delivery_option')->value(),
            $request->filled('shipping_lat') ? (float) $request->input('shipping_lat') : null,
            $request->filled('shipping_lng') ? (float) $request->input('shipping_lng') : null,
            $request->input('shipping_address'),
            $request->filled('pickup_business_id') ? $request->integer('pickup_business_id') : null,
        );

        $this->ensureCartCanBeOrdered($cart, $quote->distanceKm);

        $weight = $pricing->weight($cart);
        $totals = $pricing->totals($cart, $quote->deliveryFeeCents);

        // Authorise the card now; the seller captures it when accepting the order.
        $authorization = $gateway->authorize(
            $totals->gross,
            (string) config('services.stripe.currency'),
            [
                'user_id' => Auth::id(),
                'business_id' => $business->id,
                'delivery_option' => $quote->option,
            ],
        );

        $order = DB::transaction(function () use ($authorization, $business, $cart, $quote, $request, $totals, $weight) {
            $payment = Payment::create([
                'payment_method' => 'stripe',
                'status' => PaymentStatus::Incomplete->value,
                'transaction_id' => $authorization->id,
            ]);

            $order = Order::create([
                'user_id' => Auth::id(),
                'payment_id' => $payment->id,
                'business_id' => $business->id,
                'pickup_business_id' => $quote->pickupBusinessId,
                'order_number' => 'TOI-'.strtoupper(Str::random(8)),
                'subtotal' => OrderTotals::decimal($totals->subtotal),
                'tax' => OrderTotals::decimal($totals->tax),
                'delivery_fee' => OrderTotals::decimal($totals->deliveryFee),
                'shipping_cost' => OrderTotals::decimal($totals->shippingCost),
                'order_fee' => OrderTotals::decimal($totals->orderFee),
                'total_price' => OrderTotals::decimal($totals->total),
                'gross_price' => OrderTotals::decimal($totals->gross),
                'shipping_address' => $quote->address,
                'shipping_lat' => $quote->lat,
                'shipping_lng' => $quote->lng,
                'delivery_note' => $request->input('delivery_note'),
                'delivery_option' => $quote->option,
                'delivery_status' => DeliveryStatus::Waiting->value,
                'total_weight_actual' => $weight->actualKg,
                'total_volume' => $weight->volumeCm3,
                'total_weight_volumetric' => $weight->volumetricKg,
                'chargeable_weight' => $weight->chargeableKg(),
            ]);

            foreach ($cart->items as $item) {
                $line = $weight->lines[$item->id];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'total_price' => $item->total_price,
                    'note' => $item->note,
                    'preference_if_unavailable' => $item->preference_if_unavailable,
                    'options' => $item->options,
                    'weight_actual' => $line['actual_kg'],
                    'volume' => $line['volume_cm3'],
                    'weight_volumetric' => $line['volumetric_kg'],
                ]);
            }

            return $order;
        });

        $order->load('items.product');

        return view('checkout-payment', [
            'clientSecret' => $authorization->clientSecret,
            'order' => $order,
            'maxDistances' => [],
        ]);
    }

    /**
     * @throws ValidationException
     */
    private function ensureCartCanBeOrdered(Cart $cart, float $distanceKm): void
    {
        $business = $cart->business;

        if (! $business->is_open) {
            throw ValidationException::withMessages([
                'business' => "The business {$business->name} is currently closed and cannot accept orders.",
            ]);
        }

        foreach ($cart->items as $item) {
            $product = $item->product;

            if (! $product->is_sell) {
                throw ValidationException::withMessages(['cart' => "The product {$product->name} is not available for sale."]);
            }

            if ($product->stock < $item->quantity) {
                throw ValidationException::withMessages([
                    'cart' => "Product {$product->name} has only {$product->stock} left, not enough for {$item->quantity}.",
                ]);
            }

            if ($product->max_distance && $distanceKm > $product->max_distance) {
                throw ValidationException::withMessages([
                    'shipping_address' => "The product {$product->name} cannot be delivered further than {$product->max_distance} km.",
                ]);
            }
        }
    }

    public function success(Order $order, ConfirmOrderPayment $confirmPayment)
    {
        abort_unless($order->user_id === Auth::id(), 403);

        // Verifies the authorisation with Stripe; only the first call has side effects.
        if (! $confirmPayment->handle($order)) {
            return redirect()->route('orders.index')
                ->with('error', "We couldn't confirm the payment for order #{$order->order_number}. You have not been charged.");
        }

        $order->load('items.product');

        foreach ($order->items as $item) {
            $item->options_for_view = collect($item->options ?? [])->map(function (array $group) {
                $group['items'] = collect($group['selected'] ?? [])
                    ->map(fn (array $selected) => [
                        'name' => $selected['name'] ?? ProductOption::find($selected['id'] ?? null)?->name,
                        'price' => $selected['price'] ?? 0,
                    ])
                    ->filter(fn (array $option) => $option['name'] !== null)
                    ->values()
                    ->all();

                return $group;
            })->all();
        }

        return view('order-success', compact('order'));
    }

    /**
     * Re-price every line from current database prices before showing or
     * charging the cart, so stale or tampered totals never reach Stripe.
     */
    private function repriceCart(Cart $cart): void
    {
        $pricing = app(CartPricingService::class);

        foreach ($cart->items as $item) {
            $line = $pricing->price($item->product, $item->quantity, $item->options);

            $item->fill([
                'unit_price' => $line->unitPrice,
                'total_price' => $line->totalPrice,
                'options' => $line->options,
            ]);

            if ($item->isDirty()) {
                $item->save();
            }
        }
    }
}
