<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum RoleName: string
{
    use HasValues;

    case Customer = 'customer';
    case Seller = 'seller';
    case Partner = 'partner';
    case Courier = 'courier';
    case Admin = 'admin';
    case Superadmin = 'superadmin';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function description(): string
    {
        return match ($this) {
            self::Customer => 'Default role for users',
            self::Seller => 'Can manage a store',
            self::Partner => 'Delivery partner assigned to orders',
            self::Courier => 'Handles deliveries',
            self::Admin => 'Has admin access',
            self::Superadmin => 'Full access to system',
        };
    }
}
