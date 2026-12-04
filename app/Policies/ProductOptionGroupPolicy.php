<?php

namespace App\Policies;

use App\Models\ProductOptionGroup;
use App\Models\User;
use App\Policies\Concerns\OwnedByUsersBusiness;

class ProductOptionGroupPolicy
{
    use OwnedByUsersBusiness;

    /**
     * Sellers may only manage records that belong to their own business.
     */
    public function manage(User $user, ProductOptionGroup $record): bool
    {
        return $this->ownsBusinessOf($user, $record);
    }
}
