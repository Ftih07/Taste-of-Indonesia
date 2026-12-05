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

    /**
     * Selected options grouped for display:
     * [{group_name, items: [{name, price}]}].
     *
     * New lines store each option's name and price; older lines only have
     * ids, so missing names are looked up in one query (options that no
     * longer exist are skipped).
     *
     * @return list<array{group_name: string, items: list<array{name: string, price: float}>}>
     */
    public function getOptionsForViewAttribute(): array
    {
        $groups = $this->options ?? [];

        $missing = collect($groups)
            ->flatMap(fn ($group) => $group['selected'] ?? [])
            ->filter(fn ($selected) => empty($selected['name']) && isset($selected['id']))
            ->pluck('id')
            ->unique();

        $names = $missing->isEmpty()
            ? collect()
            : ProductOption::whereIn('id', $missing)->get(['id', 'name', 'price'])->keyBy('id');

        $view = [];

        foreach ($groups as $group) {
            $items = [];

            foreach ($group['selected'] ?? [] as $selected) {
                $known = $names->get($selected['id'] ?? null);
                $name = $selected['name'] ?? $known->name ?? null;

                if ($name !== null) {
                    $items[] = ['name' => $name, 'price' => (float) ($selected['price'] ?? $known->price ?? 0)];
                }
            }

            $view[] = ['group_name' => (string) ($group['group_name'] ?? ''), 'items' => $items];
        }

        return $view;
    }

    /**
     * What the customer wants if the item is unavailable, as readable text
     * (older orders stored a code such as "merchant_recommendation").
     */
    /**
     * Name at the time of the order (snapshot), falling back to the product.
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->product_name ?: ($this->product->name ?? 'Item');
    }

    public function getUnavailablePreferenceAttribute(): ?string
    {
        $value = trim((string) $this->preference_if_unavailable);

        return match ($value) {
            '' => null,
            'merchant_recommendation' => 'Let the store suggest a replacement',
            'remove_item', 'remove' => 'Remove it from the order',
            'cancel_order', 'cancel' => 'Cancel the whole order',
            'contact_me', 'contact' => 'Contact the customer',
            default => $value,
        };
    }
}
