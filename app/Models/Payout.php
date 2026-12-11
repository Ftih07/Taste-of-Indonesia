<?php

namespace App\Models;

use App\Enums\PayoutStatus;
use App\Observers\PayoutObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A bank transfer to a store, recorded by an admin (see SellerBalance).
 *
 * @property PayoutStatus $status
 * @property string $amount
 */
#[ObservedBy(PayoutObserver::class)]
class Payout extends Model
{
    protected $fillable = [
        'business_id',
        'amount',
        'reference',
        'status',
        'payout_date',
        'description',
    ];

    protected $casts = [
        'status' => PayoutStatus::class,
        'payout_date' => 'date',
    ];

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class)->withTrashed();
    }
}
