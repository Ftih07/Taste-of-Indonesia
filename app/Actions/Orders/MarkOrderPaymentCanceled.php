<?php

namespace App\Actions\Orders;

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

            if (! $payment || ! in_array($payment->status, ['incomplete', 'pending'], true)) {
                return false;
            }

            $payment->update(['status' => 'failed']);
            $order->update(['delivery_status' => 'canceled']);

            return true;
        });
    }
}
