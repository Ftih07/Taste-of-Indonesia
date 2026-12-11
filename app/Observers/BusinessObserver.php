<?php

namespace App\Observers;

use App\Enums\OrdersActivation;
use App\Enums\RoleName;
use App\Helpers\NotificationHelper;
use App\Models\Business;
use App\Models\User;

class BusinessObserver
{
    /**
     * Admin-managed stores are approved by definition: turning the flag on
     * verifies the store (creating/updating below then let it sell).
     */
    public function saving(Business $business): void
    {
        if ($business->managed_by_admin && $business->isDirty('managed_by_admin')) {
            $business->is_verified = true;
        }
    }

    /**
     * A business an admin creates already verified (Filament) sells straight away.
     */
    public function creating(Business $business): void
    {
        if ($business->is_verified && $business->orders_status !== OrdersActivation::Rejected) {
            $business->orders_status = OrdersActivation::Approved;
        }
    }

    public function created(Business $business): void
    {
        if ($business->is_verified) {
            $business->user?->addRole(RoleName::Seller->value);
        }
    }

    public function updating(Business $business): void
    {
        // One approval: a verified business can sell straight away (unless an
        // admin has suspended selling, i.e. orders_status = rejected).
        if (! $business->getOriginal('is_verified') && $business->is_verified) {
            $business->user?->addRole(RoleName::Seller->value);

            if ($business->orders_status !== OrdersActivation::Rejected) {
                $business->orders_status = OrdersActivation::Approved;
            }
        }

        // A verified business handed to a new owner: the new owner can sell, the old one can't.
        $originalUserId = $business->getOriginal('user_id');
        if ($business->is_verified && $business->user_id && $business->isDirty('user_id')) {
            User::find($business->user_id)?->addRole(RoleName::Seller->value);
            User::find($originalUserId)?->removeRole(RoleName::Seller->value);
        }

        // Case: cabut kepemilikan
        if ($originalUserId && is_null($business->user_id)) {
            $user = User::find($originalUserId);

            if ($user && $user->hasRole('seller')) {
                $user->removeRole('seller');
            }

            // An unowned business can't sell until someone claims it again,
            // unless the admins run it.
            if (! $business->managed_by_admin) {
                $business->is_verified = false;
                $business->orders_status = OrdersActivation::NotRequested;
            }
        }
    }

    public function restored(Business $business): void
    {
        if ($business->user && $business->is_verified) {
            $business->user->addRole('seller');
        }
    }

    public function deleted(Business $business): void
    {
        if ($business->user) {
            // Hapus role seller
            if ($business->user->hasRole('seller')) {
                $business->user->removeRole('seller');
            }

            // Kirim notifikasi penghapusan
            NotificationHelper::send(
                $business->user_id,
                'Your business has been deleted',
                'The business "'.$business->name.'" has been deleted by an admin.',
                route('dashboard') // direct to seller dashboard
            );
        }
    }
}
