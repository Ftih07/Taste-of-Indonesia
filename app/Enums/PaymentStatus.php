<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * payments.status. incomplete: card not authorised yet; pending: authorised,
 * waiting for the seller; paid: captured; failed: cancelled or expired.
 */
enum PaymentStatus: string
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
}
