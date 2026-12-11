<?php

namespace App\Actions\Orders;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Services\Cart\CartPricingService;
use App\Services\Checkout\AppliedVoucher;
use App\Services\Checkout\OrderPricing;
use App\Services\Checkout\OrderTotals;
use App\Services\Checkout\ParcelWeight;
use App\Services\Checkout\ShippingCalculator;
use App\Services\Checkout\ShippingQuote;
use App\Services\Checkout\Vouchers;
use App\Services\Payments\PaymentAuthorization;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns a customer's cart into an order awaiting payment: re-price the
 * cart, quote delivery, check stock/distance/opening hours, apply a voucher
 * code, authorise the card for the grossed-up total and store the order
 * with its lines.
 *
 * The order starts as payment "incomplete"; ConfirmOrderPayment moves it on
 * once the card is authorised.
 */
class PlaceOrder
{
    public function __construct(
        private readonly CartPricingService $cartPricing,
        private readonly ShippingCalculator $shipping,
        private readonly OrderPricing $pricing,
        private readonly PaymentGateway $gateway,
        private readonly Vouchers $vouchers,
    ) {}

    /**
     * @return array{0: Order, 1: PaymentAuthorization}
     *
     * @throws ValidationException
     */
    public function handle(
        Cart $cart,
        string $deliveryOption,
        ?float $lat = null,
        ?float $lng = null,
        ?string $address = null,
        ?int $pickupBusinessId = null,
        ?string $note = null,
        ?string $voucherCode = null,
    ): array {
        $cart->loadMissing('items.product', 'business');
        $this->cartPricing->reprice($cart);
        $business = $cart->business;

        $quote = $this->shipping->quote($business, $deliveryOption, $lat, $lng, $address, $pickupBusinessId);

        $this->ensureCanBeOrdered($cart, $quote->distanceKm);

        $voucher = filled($voucherCode)
            ? $this->vouchers->apply((string) $voucherCode, $business, (int) $cart->user_id, $this->pricing->subtotal($cart))
            : null;

        $weight = $this->pricing->weight($cart);
        $totals = $this->pricing->totals($cart, $quote->deliveryFeeCents, $voucher->discountCents ?? 0);

        // Authorise the card now; the seller captures it when accepting the order.
        $authorization = $this->gateway->authorize(
            $totals->gross,
            (string) config('services.stripe.currency'),
            [
                'user_id' => $cart->user_id,
                'business_id' => $business->id,
                'delivery_option' => $quote->option,
                'voucher' => $voucher?->voucher->code,
            ],
        );

        $order = $this->store($cart, $authorization, $quote, $totals, $weight, $note, $voucher);

        return [$order, $authorization];
    }

    private function store(Cart $cart, PaymentAuthorization $authorization, ShippingQuote $quote, OrderTotals $totals, ParcelWeight $weight, ?string $note, ?AppliedVoucher $voucher): Order
    {
        $business = $cart->business;

        return DB::transaction(function () use ($authorization, $business, $cart, $note, $quote, $totals, $weight, $voucher) {
            $payment = Payment::create([
                'payment_method' => 'stripe',
                'status' => PaymentStatus::Incomplete->value,
                'transaction_id' => $authorization->id,
            ]);

            $order = Order::create([
                'user_id' => $cart->user_id,
                'payment_id' => $payment->id,
                'business_id' => $business->id,
                'pickup_business_id' => $quote->pickupBusinessId,
                'order_number' => 'TOI-'.strtoupper(Str::random(8)),
                'subtotal' => OrderTotals::decimal($totals->subtotal),
                'voucher_id' => $voucher?->voucher->id,
                'voucher_code' => $voucher?->voucher->code,
                'discount' => OrderTotals::decimal($totals->discount),
                'tax' => OrderTotals::decimal($totals->tax),
                'delivery_fee' => OrderTotals::decimal($totals->deliveryFee),
                'shipping_cost' => OrderTotals::decimal($totals->shippingCost),
                'order_fee' => OrderTotals::decimal($totals->orderFee),
                'total_price' => OrderTotals::decimal($totals->total),
                'gross_price' => OrderTotals::decimal($totals->gross),
                'shipping_address' => $quote->address,
                'shipping_lat' => $quote->lat,
                'shipping_lng' => $quote->lng,
                'delivery_note' => $note,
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
    }

    /**
     * @throws ValidationException
     */
    private function ensureCanBeOrdered(Cart $cart, float $distanceKm): void
    {
        $business = $cart->business;

        if (! $business->takes_online_orders) {
            throw ValidationException::withMessages([
                'business' => "{$business->name} is not taking online orders right now.",
            ]);
        }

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
}
