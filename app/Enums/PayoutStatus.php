<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * payouts.status. pending: scheduled, not sent yet; paid: the bank transfer was made.
 */
enum PayoutStatus: string implements HasColor, HasLabel
{
    use HasValues;

    case Pending = 'pending';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Scheduled',
            self::Paid => 'Sent',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid => 'success',
        };
    }
}
