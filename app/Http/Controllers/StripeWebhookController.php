<?php

namespace App\Http\Controllers;

use App\Actions\Orders\ConfirmOrderPayment;
use App\Actions\Orders\MarkOrderPaymentCanceled;
use App\Actions\Orders\RefundOrder;
use App\Models\Order;
use App\Services\Payments\InvalidWebhook;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Stripe is the source of truth for payment state: this keeps orders in
 * sync even when the customer never returns to the success page.
 */
class StripeWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        PaymentGateway $gateway,
        ConfirmOrderPayment $confirmPayment,
        MarkOrderPaymentCanceled $markCanceled,
        RefundOrder $refundOrder,
    ): Response {
        try {
            $event = $gateway->parseWebhook($request->getContent(), (string) $request->header('Stripe-Signature'));
        } catch (InvalidWebhook) {
            return response('Invalid signature', 400);
        }

        $order = $event->paymentId === null ? null : Order::query()
            ->whereHas('payment', fn ($query) => $query->where('transaction_id', $event->paymentId))
            ->first();

        if ($order) {
            match ($event->type) {
                'payment_intent.amount_capturable_updated', 'payment_intent.succeeded' => $confirmPayment->handle($order),
                'payment_intent.canceled' => $markCanceled->handle($order),
                // Refunds made in the Stripe dashboard; our own are already recorded.
                'charge.refunded' => $refundOrder->syncFromProvider($order, (int) $event->amountRefunded),
                default => null,
            };
        }

        return response()->noContent();
    }
}
