<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'business_id' => Business::factory(),
            'payment_id' => Payment::factory(),
            'order_number' => 'TOI-'.strtoupper(Str::random(8)),
            'subtotal' => 20,
            'tax' => 0,
            'delivery_fee' => 5,
            'shipping_cost' => 0,
            'order_fee' => 1,
            'total_price' => 26,
            'gross_price' => 27.36,
            'shipping_address' => fake()->streetAddress(),
            'delivery_option' => 'delivery',
            'delivery_status' => 'waiting',
        ];
    }
}
