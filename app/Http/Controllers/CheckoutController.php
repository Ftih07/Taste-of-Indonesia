<?php

namespace App\Http\Controllers;

use App\Actions\Orders\ConfirmOrderPayment;
use App\Actions\Orders\PlaceOrder;
use App\Http\Requests\CheckoutRequest;
use App\Models\Business;
use App\Models\Cart;
use App\Models\Order;
use App\Services\Cart\CartPricingService;
use App\Services\Checkout\OrderPricing;
use App\Services\Checkout\OrderTotals;
use App\Services\Checkout\ShippingCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function showCheckout($businessId, OrderPricing $pricing)
    {
        $cart = Cart::where('user_id', Auth::id())
            ->where('business_id', $businessId)
            ->with('items.product', 'business')
            ->firstOrFail();

        app(CartPricingService::class)->reprice($cart);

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

    public function checkout(CheckoutRequest $request, PlaceOrder $placeOrder)
    {
        $cart = Cart::where('user_id', Auth::id())
            ->where('business_id', $request->integer('business_id'))
            ->firstOrFail();

        [$order, $authorization] = $placeOrder->handle(
            $cart,
            $request->string('delivery_option')->value(),
            $request->coordinate('shipping_lat'),
            $request->coordinate('shipping_lng'),
            $request->input('shipping_address'),
            $request->filled('pickup_business_id') ? $request->integer('pickup_business_id') : null,
            $request->input('delivery_note'),
        );

        return view('checkout-payment', [
            'clientSecret' => $authorization->clientSecret,
            'order' => $order->load('items.product'),
            'maxDistances' => [],
        ]);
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

        return view('order-success', compact('order'));
    }
}
