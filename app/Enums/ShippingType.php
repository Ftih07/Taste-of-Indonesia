<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;
use Filament\Support\Contracts\HasLabel;

/**
 * businesses.shipping_type: how the delivery fee is computed.
 */
enum ShippingType: string implements HasLabel
{
    use HasValues;

    case Flat = 'flat';
    case PerKm = 'per_km';
    case FlatPlusPerKm = 'flat_plus_per_km';

    public function label(): string
    {
        return match ($this) {
            self::Flat => 'Flat rate',
            self::PerKm => 'Per km',
            self::FlatPlusPerKm => 'Flat + per km',
        };
    }
}
