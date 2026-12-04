<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * businesses.orders_status: whether a business may sell through the site.
 */
enum OrdersActivation: string
{
    use HasValues;

    case NotRequested = 'not_requested';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }
}
