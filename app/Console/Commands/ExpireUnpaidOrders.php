<?php

namespace App\Console\Commands;

use App\Actions\Orders\MarkOrderPaymentCanceled;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Payments\PaymentGateway;
use Illuminate\Console\Command;
use Throwable;

/**
 * Orders are created before the customer pays. Cancel the ones whose
 * payment was never completed so they stop piling up and the card
 * authorisation is released.
 */
class ExpireUnpaidOrders extends Command
{
    protected $signature = 'orders:expire-unpaid {--hours=24 : Age after which an unpaid order expires}';

    protected $description = 'Cancel orders whose payment was never completed';

    public function handle(PaymentGateway $gateway, MarkOrderPaymentCanceled $markCanceled): int
    {
        $expired = 0;

        Order::query()
            ->with('payment')
            ->whereHas('payment', fn ($query) => $query->where('status', PaymentStatus::Incomplete->value))
            ->where('created_at', '<', now()->subHours((int) $this->option('hours')))
            ->each(function (Order $order) use ($gateway, $markCanceled, &$expired) {
                try {
                    if ($order->payment?->transaction_id) {
                        $gateway->cancel($order->payment->transaction_id);
                    }
                } catch (Throwable $e) {
                    // Already cancelled/expired on Stripe's side; still close it locally.
                    report($e);
                }

                $expired += (int) $markCanceled->handle($order);
            });

        $this->info("Expired {$expired} unpaid order(s).");

        return self::SUCCESS;
    }
}
