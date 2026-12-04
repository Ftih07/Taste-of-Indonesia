<?php

namespace App\Actions\Orders;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Record that the authorisation is gone (cancelled, expired or rejected).
 * Does not talk to the payment provider.
 */
class MarkOrderPaymentCanceled
{
    public function handle(Order $order): bool
    {
        return DB::transaction(function () use ($order) {
            $payment = $order->payment()->lockForUpdate()->first();

            if (! $payment || ! in_array($payment->status, [PaymentStatus::Incomplete->value, PaymentStatus::Pending->value], true)) {
                return false;
            }

            $wasAuthorised = $payment->status === PaymentStatus::Pending->value;

            $payment->update(['status' => PaymentStatus::Failed->value]);

            // Orders the customer never paid for are closed without notifying anyone.
            $wasAuthorised
                ? $order->update(['delivery_status' => DeliveryStatus::Canceled->value])
                : $order->updateQuietly(['delivery_status' => DeliveryStatus::Canceled->value]);

            return true;
        });
    }
}
