<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait OwnedByUsersBusiness
{
    /**
     * True when the record's business_id is the business the user owns.
     */
    protected function ownsBusinessOf(User $user, Model $record): bool
    {
        $businessId = $user->business?->id;

        return $businessId !== null && (int) $record->getAttribute('business_id') === $businessId;
    }
}
