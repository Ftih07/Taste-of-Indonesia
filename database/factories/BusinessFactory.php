<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Type;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type_id' => Type::factory(),
            'user_id' => User::factory(),
            'name' => fake()->company(),
            'description' => fake()->paragraph(),
            'country' => 'Australia',
            'city' => 'Melbourne',
            'address' => fake()->streetAddress(),
            'latitude' => -37.8136,
            'longitude' => 144.9631,
            'is_verified' => true,
            'orders_status' => 'approved',
            'status_mode' => 'manual_open',
            'shipping_type' => 'flat',
            'flat_rate' => 5,
            'per_km_rate' => 0,
            'per_km_unit' => 1,
            'price_per_kg' => 0,
            'supports_delivery' => true,
            'supports_pickup' => true,
            'is_virtual' => false,
        ];
    }

    public function unowned(): static
    {
        return $this->state(['user_id' => null, 'is_verified' => false]);
    }
}
