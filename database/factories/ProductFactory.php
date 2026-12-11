<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'name' => fake()->words(2, true),
            'desc' => fake()->sentence(),
            'price' => 10.00,
            'stock' => 50,
            'is_sell' => true,
            'weight' => 0,
        ];
    }
}
