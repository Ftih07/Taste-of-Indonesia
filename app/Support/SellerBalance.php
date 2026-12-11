<?php

namespace App\Support;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Models\Business;
use App\Models\Order;
use App\Models\Payout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What the marketplace owes each store. Sellers are paid by bank transfer
 * (recorded as Payout rows by an admin), so:
 *
 *   earned   = seller payout of every charged order that was delivered or
 *              collected (Order::sellerPayout(): total − fee − refunds)
 *   upcoming = the same for charged orders still on their way
 *   owed     = earned − payouts sent − payouts scheduled
 */
final readonly class SellerBalance
{
    public function __construct(
        public float $earned,
        public float $upcoming,
        public float $paidOut,
        public float $scheduled,
    ) {}

    public static function for(Business $business): self
    {
        $orders = Order::query()
            ->where('business_id', $business->id)
            ->whereHas('payment', fn ($query) => $query->where('status', PaymentStatus::Paid->value))
            ->whereIn('delivery_status', [...self::upcomingStatuses(), DeliveryStatus::Delivered->value])
            ->with('refunds')
            ->get(['id', 'business_id', 'total_price', 'order_fee', 'delivery_status']);

        [$delivered, $upcoming] = $orders->partition(fn (Order $order) => $order->delivery_status === DeliveryStatus::Delivered);

        $payouts = $business->payouts()->selectRaw('status, SUM(amount) as total')->groupBy('status')->pluck('total', 'status');

        return new self(
            earned: self::sum($delivered->map->sellerPayout()->all()),
            upcoming: self::sum($upcoming->map->sellerPayout()->all()),
            paidOut: (float) ($payouts[PayoutStatus::Paid->value] ?? 0),
            scheduled: (float) ($payouts[PayoutStatus::Pending->value] ?? 0),
        );
    }

    /**
     * Amount still to transfer (negative if a store was paid ahead).
     */
    public function owed(): float
    {
        return round($this->earned - $this->paidOut - $this->scheduled, 2);
    }

    /**
     * Stores with money owed, largest first: business id => amount. Same
     * rule as for(), computed in SQL for the admin overview.
     *
     * @return array<int, float>
     */
    public static function owedByBusiness(): array
    {
        $refunds = DB::table('refunds')->selectRaw('order_id, SUM(amount) as refunded')->groupBy('order_id');

        $earned = Order::query()
            ->leftJoinSub($refunds, 'r', 'r.order_id', '=', 'orders.id')
            ->whereHas('payment', fn (Builder $query) => $query->where('status', PaymentStatus::Paid->value))
            ->where('delivery_status', DeliveryStatus::Delivered->value)
            ->groupBy('business_id')
            ->selectRaw('business_id, SUM(GREATEST(0, total_price - order_fee - COALESCE(r.refunded, 0))) as earned')
            ->pluck('earned', 'business_id');

        $paid = Payout::query()->groupBy('business_id')->selectRaw('business_id, SUM(amount) as total')->pluck('total', 'business_id');

        return $earned
            ->map(fn ($amount, $businessId) => round((float) $amount - (float) ($paid[$businessId] ?? 0), 2))
            ->filter(fn (float $owed) => $owed > 0)
            ->sortDesc()
            ->all();
    }

    /**
     * @return list<string>
     */
    private static function upcomingStatuses(): array
    {
        return [DeliveryStatus::Confirmed->value, DeliveryStatus::Assigned->value, DeliveryStatus::OnDelivery->value];
    }

    /**
     * @param  list<float>  $amounts
     */
    private static function sum(array $amounts): float
    {
        return array_sum(array_map(fn (float $amount) => (int) round($amount * 100), $amounts)) / 100;
    }
}
