<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Enums\DiscountType;
use App\Enums\PaymentStatus;
use Database\Factories\VoucherFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A discount code for chosen stores (see App\Services\Checkout\Vouchers).
 * The store bears the discount.
 */
class Voucher extends Model
{
    /** @use HasFactory<VoucherFactory> */
    use HasFactory;

    protected $fillable = [
        'code', 'name', 'description', 'discount_type', 'discount_value', 'max_discount', 'min_subtotal',
        'usage_limit', 'per_customer_limit', 'starts_at', 'ends_at', 'is_active',
    ];

    protected $casts = [
        'discount_type' => DiscountType::class,
        'discount_value' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'min_subtotal' => 'decimal:2',
        'usage_limit' => 'integer',
        'per_customer_limit' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(fn (Voucher $voucher) => $voucher->code = strtoupper(trim((string) $voucher->code)));
    }

    /** @return BelongsToMany<Business, $this> */
    public function businesses(): BelongsToMany
    {
        return $this->belongsToMany(Business::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Orders that count as a use: placed (card authorised or charged) and
     * not cancelled. Abandoned checkouts and cancelled orders free the use.
     *
     * @return HasMany<Order, $this>
     */
    public function uses(): HasMany
    {
        return $this->orders()
            ->where('delivery_status', '!=', DeliveryStatus::Canceled->value)
            ->whereHas('payment', fn (Builder $q) => $q->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::Paid->value]));
    }

    /**
     * The discount on an items subtotal, in cents (never more than the subtotal).
     */
    public function discountCents(int $subtotalCents): int
    {
        $discount = $this->discount_type === DiscountType::Percent
            ? (int) round($subtotalCents * (float) $this->discount_value / 100)
            : (int) round((float) $this->discount_value * 100);

        if ($this->discount_type === DiscountType::Percent && $this->max_discount !== null) {
            $discount = min($discount, (int) round((float) $this->max_discount * 100));
        }

        return max(0, min($discount, $subtotalCents));
    }

    /** "15% off (up to A$10)" / "A$5 off". */
    public function summary(): string
    {
        if ($this->discount_type === DiscountType::Fixed) {
            return 'A$'.number_format((float) $this->discount_value, 2).' off';
        }

        return rtrim(rtrim(number_format((float) $this->discount_value, 2), '0'), '.').'% off'
            .($this->max_discount !== null ? ' (up to A$'.number_format((float) $this->max_discount, 2).')' : '');
    }
}
