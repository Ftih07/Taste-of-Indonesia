<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money returned to the customer for a charged order (see RefundOrder).
 *
 * @property string $amount
 */
class Refund extends Model
{
    protected $fillable = ['order_id', 'amount', 'reason', 'provider_refund_id', 'refunded_by'];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function refundedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    public function amountInCents(): int
    {
        return (int) round((float) $this->amount * 100);
    }
}
