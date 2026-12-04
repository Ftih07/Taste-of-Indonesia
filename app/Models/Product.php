<?php

namespace App\Models; // Defines the namespace of this model, following Laravel's MVC structure

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// Imports the base Eloquent Model class

class Product extends Model
{
    use HasFactory;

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

    public function reduceStock()
    {
        foreach ($this->items as $item) {
            $product = $item->product;
            if ($product->stock !== null) {
                $product->stock = max(0, $product->stock - $item->quantity);
                $product->save();
            }
        }
    }

    public function getVolumeAttribute()
    {
        if ($this->length && $this->width && $this->height) {
            return $this->length * $this->width * $this->height; // cm³
        }

        return 0;
    }
}
