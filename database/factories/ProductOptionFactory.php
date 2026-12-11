<?php

namespace Database\Factories;

use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductOption>
 */
class ProductOptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_option_groups_id' => ProductOptionGroup::factory(),
            'name' => fake()->word(),
            'price' => 1.50,
        ];
    }
}
