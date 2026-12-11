<?php

namespace Database\Factories;

use App\Models\Voucher;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Voucher>
 */
class VoucherFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'TEST'.Str::upper(Str::random(6)),
            'name' => 'Test voucher',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'max_discount' => null,
            'min_subtotal' => null,
            'usage_limit' => null,
            'per_customer_limit' => 1,
            'starts_at' => null,
            'ends_at' => null,
            'is_active' => true,
        ];
    }

    public function fixed(float $amount): static
    {
        return $this->state(['discount_type' => 'fixed', 'discount_value' => $amount]);
    }
}
