<?php

// app/Models/Order.php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Enums\FulfilledBy;
use App\Enums\PaymentStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property DeliveryStatus|null $delivery_status
 * @property FulfilledBy|null $fulfilled_by
 */
class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'cart_id',
        'payment_id',
        'business_id',
        'pickup_business_id', // wajib kalau mau mass assignment
        'order_number',
        'invoice_path', // ✅ tambahin
        'subtotal',
        'voucher_id',
        'voucher_code',
        'discount',
        'tax',
        'total_weight_actual',
        'total_volume',
        'total_weight_volumetric',
        'chargeable_weight',
        'delivery_fee',
        'shipping_cost',
        'order_fee',
        'total_price',
        'gross_price',
        'shipping_address',
        'shipping_lat',
        'shipping_lng',
        'delivery_note',
        'delivery_option',
        'fulfilled_by',
        'delivery_status',
        'order_date',
        'partner_id',
    ];

    protected $casts = [
        'order_date' => 'datetime',
        'delivery_status' => DeliveryStatus::class,
        'fulfilled_by' => FulfilledBy::class,
    ];

    /** @return BelongsTo<Voucher, $this> */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    /**
     * The price lines customers see (order page, payment, success), in AUD;
     * a voucher shows as a negative line. The total is gross_price.
     *
     * @return array<string, float>
     */
    public function priceRows(): array
    {
        return array_filter([
            'Subtotal' => (float) $this->subtotal,
            'Voucher '.$this->voucher_code => (float) $this->discount > 0 ? -(float) $this->discount : null,
            'Delivery fee' => (float) $this->delivery_fee,
            'Shipping (by weight)' => (float) $this->shipping_cost,
            'Service fee' => (float) $this->order_fee,
            'Card processing fee' => (float) $this->gross_price - (float) $this->total_price,
        ], fn ($amount) => $amount !== null);
    }

    /** @return BelongsTo<Cart, $this> */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        // Orders keep showing the business after it is (soft) deleted.
        return $this->belongsTo(Business::class)->withTrashed();
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** @return BelongsTo<User, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'partner_id');
    }

    /** @return HasOne<Testimonial, $this> */
    public function testimonial(): HasOne
    {
        return $this->hasOne(Testimonial::class);
    }

    public function scopeValid($query)
    {
        return $query
            ->whereHas('payment', fn ($q) => $q->whereNotIn('status', [PaymentStatus::Incomplete->value, PaymentStatus::Failed->value]))
            ->whereNotIn('delivery_status', [DeliveryStatus::Waiting->value, DeliveryStatus::Canceled->value]);
    }

    /** @return BelongsTo<Business, $this> */
    public function pickupBusiness(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'pickup_business_id');
    }

    /**
     * When this order is cancelled automatically if the store hasn't accepted
     * it yet (null once accepted, cancelled or not paid for).
     */
    public function acceptDeadline(): ?CarbonInterface
    {
        if ($this->delivery_status !== DeliveryStatus::Waiting || $this->payment?->status !== PaymentStatus::Pending) {
            return null;
        }

        return $this->created_at?->copy()->addHours((int) config('marketplace.accept_within_hours'));
    }

    /**
     * What the customer's card was charged, in cents (gross_price includes the card fee).
     */
    public function chargedCents(): int
    {
        return (int) round((float) $this->gross_price * 100);
    }

    public function refundedCents(): int
    {
        return (int) $this->refunds->sum(fn (Refund $refund) => $refund->amountInCents());
    }

    /**
     * How much can still be refunded: only captured payments, and never more than was charged.
     */
    public function refundableCents(): int
    {
        if ($this->payment?->status !== PaymentStatus::Paid) {
            return 0;
        }

        return max(0, $this->chargedCents() - $this->refundedCents());
    }

    public function isFullyRefunded(): bool
    {
        return $this->payment?->status === PaymentStatus::Paid && $this->refundableCents() === 0;
    }

    /**
     * The store's share: the order total minus the marketplace fee, minus any
     * refunds (refunds come out of the store's share, never below zero).
     */
    public function sellerPayout(): float
    {
        $cents = (int) round(((float) $this->total_price - (float) $this->order_fee) * 100) - $this->refundedCents();

        return max(0, $cents) / 100;
    }

    public function getInvoiceUrlAttribute(): ?string
    {
        if (! $this->invoice_path) {
            return null;
        }

        // Served by OrderInvoiceController after an authorisation check (private disk).
        return route('orders.invoice', $this);
    }
}
