<?php

namespace App\Console\Commands;

use App\Actions\Orders\MarkOrderPaymentCanceled;
use App\Actions\Orders\RejectOrder;
use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Helpers\NotificationHelper;
use App\Models\Activity;
use App\Models\Order;
use App\Services\Payments\PaymentGateway;
use Illuminate\Console\Command;
use Throwable;

/**
 * A paid-for order holds the customer's card until the store accepts it.
 * Stores that never respond would leave the hold in place for days (Stripe
 * drops it after about a week), so cancel those orders after
 * marketplace.accept_within_hours. The customer is notified through
 * OrderStatusChanged like any cancellation.
 */
class ExpireUnacceptedOrders extends Command
{
    protected $signature = 'orders:expire-unaccepted {--hours= : Override marketplace.accept_within_hours}';

    protected $description = 'Cancel paid orders that the store has not accepted in time';

    public function handle(RejectOrder $reject, PaymentGateway $gateway, MarkOrderPaymentCanceled $markCanceled): int
    {
        $hours = (int) ($this->option('hours') ?? config('marketplace.accept_within_hours'));
        $expired = 0;

        Order::query()
            ->with(['payment', 'business:id,user_id'])
            ->where('delivery_status', DeliveryStatus::Waiting->value)
            ->whereHas('payment', fn ($query) => $query->where('status', PaymentStatus::Pending->value))
            ->where('created_at', '<', now()->subHours($hours))
            ->each(function (Order $order) use ($reject, $gateway, $markCanceled, $hours, &$expired) {
                try {
                    $reject->handle($order);
                } catch (Throwable $e) {
                    // Stripe may already have dropped the hold; anything else is
                    // retried next run. One bad payment must not stop the others.
                    try {
                        $dropped = $gateway->status((string) $order->payment?->transaction_id) === 'canceled';
                    } catch (Throwable) {
                        $dropped = false;
                    }

                    if (! $dropped) {
                        report($e);

                        return;
                    }

                    $markCanceled->handle($order);
                }

                $expired++;
                $this->tellTheStore($order, $hours);
            });

        $this->info("Cancelled {$expired} order(s) that were not accepted within {$hours} hours.");

        return self::SUCCESS;
    }

    private function tellTheStore(Order $order, int $hours): void
    {
        $text = "Order #{$order->order_number} was cancelled because it wasn't accepted within {$hours} hours. The customer's card was released.";

        Activity::create([
            'business_id' => $order->business_id,
            'type' => 'order',
            'title' => 'Order expired',
            'description' => $text,
        ]);

        if ($order->business?->user_id) {
            NotificationHelper::send($order->business->user_id, 'Order expired', $text, route('dashboard.orders.show', $order->id));
        }
    }
}
