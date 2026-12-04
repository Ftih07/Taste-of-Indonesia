<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use App\Policies\Concerns\OwnedByUsersBusiness;

class ProductPolicy
{
    use OwnedByUsersBusiness;

    /**
     * Sellers may only manage records that belong to their own business.
     */
    public function manage(User $user, Product $record): bool
    {
        return $this->ownsBusinessOf($user, $record);
    }
}
