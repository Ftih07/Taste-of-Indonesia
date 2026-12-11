<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;
use App\Policies\Concerns\OwnedByUsersBusiness;

class CategoryPolicy
{
    use OwnedByUsersBusiness;

    /**
     * Sellers may only manage records that belong to their own business.
     */
    public function manage(User $user, Category $record): bool
    {
        return $this->ownsBusinessOf($user, $record);
    }
}
