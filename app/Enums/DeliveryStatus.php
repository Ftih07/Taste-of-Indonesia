<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * orders.delivery_status. Not cast on the model yet: Blade views still
 * compare plain strings, so use ->value when reading or writing.
 */
enum DeliveryStatus: string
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
     * Statuses a seller may set after accepting an order.
     *
     * @return list<self>
     */
    public static function sellerSettable(): array
    {
        return [self::Assigned, self::OnDelivery, self::Delivered];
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
