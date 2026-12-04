<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'user_id' => User::factory(),
            'name' => fake()->name(),
            'description' => fake()->sentence(),
            'rating' => 5,
        ];
    }
}
