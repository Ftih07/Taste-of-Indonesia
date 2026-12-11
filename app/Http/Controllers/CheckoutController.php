<?php

namespace App\Http\Controllers;

use App\Actions\Orders\ConfirmOrderPayment;
use App\Actions\Orders\PlaceOrder;
use App\Enums\DeliveryStatus;
use App\Http\Requests\CheckoutRequest;
use App\Models\Business;
use App\Models\Cart;
use App\Models\Order;
use App\Services\Cart\CartPricingService;
use App\Services\Checkout\OrderPricing;
use App\Services\Checkout\OrderTotals;
use App\Services\Checkout\ShippingCalculator;
use App\Services\Checkout\Vouchers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function showCheckout($businessId, OrderPricing $pricing, CartPricingService $cartPricing)
    {
        $cart = Cart::where('user_id', Auth::id())
            ->where('business_id', $businessId)
            ->with('items.product', 'business.pickupLocations')
            ->firstOrFail();

        $cartPricing->reprice($cart);
        $weight = $pricing->weight($cart);

        return view('checkout', [
            'cart' => $cart,
            'business' => $cart->business,
            'weight' => $weight,
            // Pickup is free of delivery fees, so its totals are known up front.
            'pickupTotals' => $pricing->totals($cart, 0)->toArray(),
            'maxDistances' => $cart->items->mapWithKeys(fn ($item) => [
                $item->product_id => ['name' => $item->product->name, 'max_distance' => $item->product->max_distance],
            ]),
        ]);
    }

    /**
     * Live delivery-fee preview for the checkout map (JSON).
     */
    public function calculateShipping(Request $request, ShippingCalculator $shipping, OrderPricing $pricing, Vouchers $vouchers)
    {
        $request->validate([
            'business_id' => 'required|exists:businesses,id',
            'shipping_lat' => 'required|numeric|between:-90,90',
            'shipping_lng' => 'required|numeric|between:-180,180',
            'delivery_option' => 'required|in:pickup,delivery',
            'voucher_code' => 'nullable|string|max:50',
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

        $cart = Cart::where('user_id', Auth::id())
            ->where('business_id', $request->integer('business_id'))
            ->with('items.product', 'business')
            ->first();

        return response()->json([
            'distance_km' => round($quote->distanceKm, 2),
            'delivery_fee' => OrderTotals::decimal($quote->deliveryFeeCents),
            // Exactly what checkout will charge for this cart and destination.
            'totals' => $cart ? $pricing->totals($cart, $quote->deliveryFeeCents, $this->previewDiscount($cart, $request->input('voucher_code'), $vouchers, $pricing))->toArray() : null,
        ]);
    }

    /**
     * Check a voucher code against the cart and return the discount plus the
     * pickup totals with it (JSON). Delivery totals come from the shipping
     * preview, which takes the same code.
     */
    public function voucher(Request $request, Vouchers $vouchers, OrderPricing $pricing, CartPricingService $cartPricing)
    {
        $validated = $request->validate([
            'business_id' => 'required|integer',
            'voucher_code' => 'required|string|max:50',
        ]);

        $cart = Cart::where('user_id', Auth::id())
            ->where('business_id', $validated['business_id'])
            ->with('items.product', 'business')
            ->firstOrFail();
        $cartPricing->reprice($cart);

        try {
            $applied = $vouchers->apply($validated['voucher_code'], $cart->business, (int) Auth::id(), $pricing->subtotal($cart));
        } catch (ValidationException $e) {
            return response()->json(['error' => collect($e->errors())->flatten()->first()], 422);
        }

        return response()->json([
            'voucher' => [
                'code' => $applied->voucher->code,
                'name' => $applied->voucher->name,
                'summary' => $applied->voucher->summary(),
                'discount' => OrderTotals::decimal($applied->discountCents),
            ],
            'pickup_totals' => $pricing->totals($cart, 0, $applied->discountCents)->toArray(),
        ]);
    }

    /** A voucher that no longer applies just previews without a discount; checkout reports why. */
    private function previewDiscount(Cart $cart, ?string $code, Vouchers $vouchers, OrderPricing $pricing): int
    {
        if (blank($code)) {
            return 0;
        }

        try {
            return $vouchers->apply($code, $cart->business, (int) $cart->user_id, $pricing->subtotal($cart))->discountCents;
        } catch (ValidationException) {
            return 0;
        }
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
            $request->input('voucher_code'),
        );

        return view('checkout-payment', [
            'clientSecret' => $authorization->clientSecret,
            'order' => $order->load('items.product', 'business'),
        ]);
    }

    public function success(Order $order, ConfirmOrderPayment $confirmPayment)
    {
        abort_unless($order->user_id === Auth::id(), 403);

        // Verifies the authorisation with Stripe; only the first call has side effects.
        if (! $confirmPayment->handle($order)) {
            $order->refresh();

            return redirect()->route('orders.index')->with('error', $order->voucher_code && $order->delivery_status === DeliveryStatus::Canceled
                ? "Voucher {$order->voucher_code} was used up before your payment for order #{$order->order_number} went through, so the order was cancelled. You have not been charged."
                : "We couldn't confirm the payment for order #{$order->order_number}. You have not been charged.");
        }

        $order->load('items.product', 'business');

        return view('order-success', compact('order'));
    }
}
