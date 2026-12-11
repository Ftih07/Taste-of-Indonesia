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

    /**
     * The physical store a virtual store's pickup order is collected from:
     * it sees the order on its "Pickups here" page and hands it over.
     */
    public function handOver(User $user, Order $record): bool
    {
        $businessId = $user->business?->id;

        return $businessId !== null
            && $record->delivery_option === 'pickup'
            && (int) $record->pickup_business_id === $businessId;
    }

    /**
     * The invoice carries the customer's details: only the buyer, the store and admins.
     */
    public function viewInvoice(User $user, Order $record): bool
    {
        return (int) $record->user_id === (int) $user->id
            || $this->ownsBusinessOf($user, $record)
            || $user->isAdmin();
    }
}
