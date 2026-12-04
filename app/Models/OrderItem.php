<?php

namespace App\Models;

use App\Casts\SelectedOptions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'quantity',
        'weight_actual',
        'volume',
        'weight_volumetric',
        'unit_price',
        'total_price',
        'note',
        'preference_if_unavailable',
        'options',
    ];

    protected $casts = [
        'options' => SelectedOptions::class,
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        // Order history keeps its products after they are (soft) deleted.
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
