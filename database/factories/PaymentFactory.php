<?php

namespace Database\Factories;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payment_method' => 'stripe',
            'status' => 'pending',
            'transaction_id' => 'pi_'.Str::random(24),
        ];
    }

    public function status(string $status): static
    {
        return $this->state(['status' => $status]);
    }
}
