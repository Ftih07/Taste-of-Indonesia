<?php

namespace App\Services\Cart;

final readonly class PricedLine
{
    /**
     * @param  list<array{group_id: int, group_name: string, selected: list<array{id: int, name: string, price: float}>}>|null  $options
     */
    public function __construct(
        public float $unitPrice,
        public float $totalPrice,
        public ?array $options,
    ) {}
}
