<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;
use Filament\Support\Contracts\HasLabel;

/**
 * orders.fulfilled_by: who takes a delivery order to the customer.
 */
enum FulfilledBy: string implements HasLabel
{
    use HasValues;

    case Seller = 'seller';
    case Courier = 'courier';

    public function label(): string
    {
        return match ($this) {
            self::Seller => 'Seller delivers',
            self::Courier => 'Platform courier',
        };
    }
}
