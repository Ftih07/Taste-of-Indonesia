<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The customer's card was authorised for this order (once per order), so
 * the store now has to accept it. Fired by ConfirmOrderPayment.
 */
class OrderPlaced
{
    use Dispatchable;

    public function __construct(public readonly Order $order) {}
}
