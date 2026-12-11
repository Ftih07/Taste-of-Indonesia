<?php

namespace App\Actions\Orders;

use App\Enums\PaymentStatus;
use App\Events\OrderPlaced;
use App\Models\Activity;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Checkout\Vouchers;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\DB;

/**
 * Moves an order from "incomplete" to "pending" (authorised, waiting for
 * the seller) once the payment provider confirms the card was authorised.
 *
 * Called from the success page and from the Stripe webhook, so it is safe
 * to run more than once: only the first call has side effects.
 */
class ConfirmOrderPayment
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly MarkOrderPaymentCanceled $markCanceled,
        private readonly StoreInvoice $storeInvoice,
        private readonly Vouchers $vouchers,
    ) {}

    /**
     * @return bool true when the order is paid for (pending or already captured)
     */
    public function handle(Order $order): bool
    {
        $payment = $order->payment;

        if (! $payment) {
            return false;
        }

        if ($payment->status !== PaymentStatus::Incomplete) {
            return in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::Paid], true);
        }

        $status = $this->gateway->status((string) $payment->transaction_id);

        if ($status === 'canceled') {
            $this->markCanceled->handle($order);

            return false;
        }

        if (! in_array($status, ['requires_capture', 'succeeded'], true)) {
            return false;
        }

        $confirmedNow = DB::transaction(function () use ($order) {
            $payment = Payment::whereKey($order->payment_id)->lockForUpdate()->firstOrFail();

            if ($payment->status !== PaymentStatus::Incomplete) {
                return false;
            }

            // Two checkouts with the same voucher can race; the one confirmed
            // second loses if that used up the voucher (the voucher row is locked).
            if ($order->voucher_id && $this->vouchers->exhaustedFor($order)) {
                return 'voucher_used_up';
            }

            $payment->update(['status' => PaymentStatus::Pending->value]);

            Activity::create([
                'business_id' => $order->business_id,
                'type' => 'order',
                'title' => 'New Order Received',
                'description' => "Order #{$order->order_number} received with {$order->items()->count()} item(s).",
            ]);

            // Only the cart for this business; the customer may have carts elsewhere.
            Cart::where('user_id', $order->user_id)
                ->where('business_id', $order->business_id)
                ->get()
                ->each(function (Cart $cart) {
                    $cart->items()->delete();
                    $cart->delete();
                });

            return true;
        });

        if ($confirmedNow === 'voucher_used_up') {
            $this->gateway->cancel((string) $payment->transaction_id);
            $this->markCanceled->handle($order);

            return false;
        }

        if ($confirmedNow === true) {
            $order = $order->fresh(['items.product', 'business', 'user', 'payment']);
            $this->storeInvoice->handle($order);
            OrderPlaced::dispatch($order);
        }

        return true;
    }
}
