<?php

namespace App\Models; // Defines the namespace of this model, following Laravel's MVC structure

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

// Imports the base Eloquent Model class

class Product extends Model
{
    use HasFactory, SoftDeletes;

    // Specifies the attributes that are mass assignable
    protected $fillable = [
        'business_id',
        'name',
        'image',
        'type',
        'desc',
        'weight',
        'length',
        'width',
        'height',
        'variants',
        'serving',
        'price',
        'max_distance',
        'is_sell',
        'stock',
    ];

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class); // Defines a one-to-many inverse relationship
    }

    protected $casts = [
        'variants' => 'array',
        'is_sell' => 'boolean',
    ];

    /** @return BelongsToMany<Category, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product');
    }

    /** @return BelongsToMany<ProductOptionGroup, $this> */
    public function optionGroups(): BelongsToMany
    {
        return $this->belongsToMany(ProductOptionGroup::class, 'product_option_group_product', 'product_id', 'product_option_groups_id');
    }

    public function getVolumeAttribute()
    {
        if ($this->length && $this->width && $this->height) {
            return $this->length * $this->width * $this->height; // cm³
        }

        return 0;
    }

    protected static function booted(): void
    {
        // A removed product can no longer be bought: take it out of open carts.
        static::deleted(function (Product $product) {
            CartItem::where('product_id', $product->id)->delete();
        });
    }
}
