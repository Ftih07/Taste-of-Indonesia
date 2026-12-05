<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * orders.delivery_status (cast on Order).
 */
enum DeliveryStatus: string implements HasColor, HasLabel
{
    use HasValues;

    case Waiting = 'waiting';
    case Confirmed = 'confirmed';
    case Assigned = 'assigned';
    case OnDelivery = 'on_delivery';
    case Delivered = 'delivered';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::OnDelivery => 'On Delivery',
            default => ucfirst($this->value),
        };
    }

    /**
     * Filament colour.
     */
    public function getColor(): string
    {
        return $this->color();
    }

    public function color(): string
    {
        return match ($this) {
            self::Waiting => 'warning',
            self::Confirmed, self::Assigned => 'info',
            self::OnDelivery => 'primary',
            self::Delivered => 'success',
            self::Canceled => 'danger',
        };
    }

    /**
     * @return array<string, string> value => colour
     */
    public static function colors(): array
    {
        $colors = [];
        foreach (self::cases() as $case) {
            $colors[$case->value] = $case->color();
        }

        return $colors;
    }
}
