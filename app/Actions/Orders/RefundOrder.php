<?php

namespace App\Actions\Orders;

use App\Enums\PaymentStatus;
use App\Helpers\NotificationHelper;
use App\Mail\Orders\OrderRefunded;
use App\Models\Activity;
use App\Models\Order;
use App\Models\Refund;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Return money for a charged (captured) order, in full or in part. The
 * order row is locked while the provider is called, so a Stripe webhook
 * reporting the same refund waits and then sees it recorded.
 */
class RefundOrder
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    /**
     * @param  int|null  $amountInCents  null refunds everything still refundable
     * @param  bool  $notify  email the customer (off when the cancellation email already says so)
     *
     * @throws OrderStateException
     */
    public function handle(Order $order, ?int $amountInCents = null, ?string $reason = null, ?User $by = null, bool $notify = true): Refund
    {
        $refund = DB::transaction(function () use ($order, $amountInCents, $reason, $by) {
            $order = Order::with(['payment', 'refunds'])->lockForUpdate()->findOrFail($order->id);

            if ($order->payment?->status !== PaymentStatus::Paid) {
                throw new OrderStateException('Only charged orders can be refunded. Cancel the payment instead.');
            }

            $refundable = $order->refundableCents();
            $amount = $amountInCents ?? $refundable;

            if ($refundable === 0) {
                throw new OrderStateException('This order has already been refunded in full.');
            }

            if ($amount <= 0 || $amount > $refundable) {
                throw new OrderStateException('A refund must be between A$0.01 and A$'.number_format($refundable / 100, 2).'.');
            }

            $key = "order-{$order->id}-refund-{$order->refunds->count()}-{$amount}";
            $providerId = $this->gateway->refund((string) $order->payment->transaction_id, $amount, $key);

            return $order->refunds()->create([
                'amount' => $amount / 100,
                'reason' => $reason,
                'provider_refund_id' => $providerId,
                'refunded_by' => $by?->id,
            ]);
        });

        $this->record($order, $refund, $notify);

        return $refund;
    }

    /**
     * Stripe reported the total refunded on the charge (charge.refunded):
     * record any part refunded outside the app, e.g. from the Stripe dashboard.
     */
    public function syncFromProvider(Order $order, int $totalRefundedInCents): ?Refund
    {
        $refund = DB::transaction(function () use ($order, $totalRefundedInCents) {
            $order = Order::with(['payment', 'refunds'])->lockForUpdate()->findOrFail($order->id);
            $missing = min($totalRefundedInCents, $order->chargedCents()) - $order->refundedCents();

            if ($order->payment?->status !== PaymentStatus::Paid || $missing <= 0) {
                return null;
            }

            return $order->refunds()->create([
                'amount' => $missing / 100,
                'reason' => 'Refunded in Stripe',
            ]);
        });

        if ($refund) {
            $this->record($order, $refund, true);
        }

        return $refund;
    }

    private function record(Order $order, Refund $refund, bool $notify): void
    {
        $amount = 'A$'.number_format((float) $refund->amount, 2);

        Activity::create([
            'business_id' => $order->business_id,
            'type' => 'order',
            'title' => 'Order refunded',
            'description' => "{$amount} was refunded to the customer for order #{$order->order_number}".($refund->reason ? " ({$refund->reason})." : '.'),
        ]);

        if (! $notify) {
            return;
        }

        NotificationHelper::send(
            $order->user_id,
            'Refund on its way',
            "{$amount} for order #{$order->order_number} is being refunded to your card.",
            route('orders.tracking', $order->id),
        );

        if ($order->user) {
            Mail::to($order->user)->queue(new OrderRefunded($order, $refund));
        }
    }
}
