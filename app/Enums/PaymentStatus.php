<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * payments.status. incomplete: card not authorised yet; pending: authorised,
 * waiting for the seller; paid: captured; failed: cancelled or expired.
 */
enum PaymentStatus: string implements HasColor, HasLabel
{
    use HasValues;

    case Incomplete = 'incomplete';
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Incomplete => 'gray',
            self::Pending => 'warning',
            self::Paid => 'success',
            self::Failed => 'danger',
        };
    }
}
