<?php

// app/Models/Order.php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Enums\FulfilledBy;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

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

    public function getInvoiceUrlAttribute(): ?string
    {
        if (! $this->invoice_path) {
            return null;
        }

        // Opsi A: kalau file disimpan di public disk (storage:link)
        return Storage::disk('public')->url($this->invoice_path);

        // Opsi B (lebih aman): gunakan route terproteksi yang serve file
        // return route('orders.invoice.download', $this->id);
    }
}
