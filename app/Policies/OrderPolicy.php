<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\Policies\Concerns\OwnedByUsersBusiness;

class OrderPolicy
{
    use OwnedByUsersBusiness;

    /**
     * Sellers may only manage records that belong to their own business.
     */
    public function manage(User $user, Order $record): bool
    {
        return $this->ownsBusinessOf($user, $record);
    }
}
