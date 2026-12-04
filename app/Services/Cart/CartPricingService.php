<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

/**
 * Prices a cart line from the database only.
 *
 * The browser sends the product id, a quantity and the ids of the options
 * the customer ticked. Prices, group names and the option/product
 * relationship are always read from the database, so a tampered request
 * cannot change what the customer is charged.
 */
class CartPricingService
{
    /**
     * @param  array<int, mixed>|string|null  $options  Option groups as sent by the client:
     *                                                  [{group_id?, group_name?, selected: [{id, price?}]}]
     */
    public function price(Product $product, int $quantity, array|string|null $options): PricedLine
    {
        $selectedIds = $this->selectedOptionIds($options);

        $groups = $product->optionGroups()->with('options')->orderBy('product_option_groups.id')->get();

        $optionToGroup = [];
        foreach ($groups as $group) {
            foreach ($group->options as $option) {
                $optionToGroup[$option->id] = $group;
            }
        }

        $unknown = array_diff($selectedIds, array_keys($optionToGroup));
        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'options' => 'One or more selected options are not available for this product.',
            ]);
        }

        $normalized = [];
        $optionsPerUnit = 0.0;

        foreach ($groups as $group) {
            $picked = $group->options
                ->filter(fn ($option) => in_array($option->id, $selectedIds, true))
                ->sortBy('id')
                ->values();

            if ($group->is_required && $picked->isEmpty()) {
                throw ValidationException::withMessages([
                    'options' => "Please choose an option for \"{$group->name}\".",
                ]);
            }

            if ($group->max_selection > 0 && $picked->count() > $group->max_selection) {
                throw ValidationException::withMessages([
                    'options' => "You can choose at most {$group->max_selection} option(s) for \"{$group->name}\".",
                ]);
            }

            if ($picked->isEmpty()) {
                continue;
            }

            $normalized[] = [
                'group_id' => $group->id,
                'group_name' => $group->name,
                'selected' => $picked->map(fn ($option) => [
                    'id' => $option->id,
                    'name' => $option->name,
                    'price' => round((float) $option->price, 2),
                ])->all(),
            ];

            $optionsPerUnit += $picked->sum(fn ($option) => (float) $option->price);
        }

        $unitPrice = round((float) $product->price, 2);

        return new PricedLine(
            unitPrice: $unitPrice,
            totalPrice: round(($unitPrice + $optionsPerUnit) * $quantity, 2),
            options: $normalized === [] ? null : $normalized,
        );
    }

    /**
     * Re-price every line of a cart from current database prices, so stale
     * or tampered totals never reach the payment provider.
     */
    public function reprice(Cart $cart): void
    {
        foreach ($cart->items as $item) {
            $line = $this->price($item->product, $item->quantity, $item->options);

            $item->fill([
                'unit_price' => $line->unitPrice,
                'total_price' => $line->totalPrice,
                'options' => $line->options,
            ]);

            if ($item->isDirty()) {
                $item->save();
            }
        }
    }

    /**
     * @param  array<int, mixed>|string|null  $options
     * @return list<int>
     */
    private function selectedOptionIds(array|string|null $options): array
    {
        if (is_string($options)) {
            $options = json_decode($options, true);
        }

        if (! is_array($options)) {
            return [];
        }

        $ids = [];
        foreach ($options as $group) {
            foreach ((array) ($group['selected'] ?? []) as $selected) {
                if (is_array($selected) && isset($selected['id']) && is_numeric($selected['id'])) {
                    $ids[] = (int) $selected['id'];
                }
            }
        }

        return array_values(array_unique($ids));
    }
}
