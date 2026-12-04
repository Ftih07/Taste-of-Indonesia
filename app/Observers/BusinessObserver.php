<?php

namespace App\Observers;

use App\Helpers\NotificationHelper;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;

class BusinessObserver
{
    public function updating(Business $business): void
    {
        // Case: bisnis baru diverifikasi
        if (! $business->getOriginal('is_verified') && $business->is_verified) {
            $user = $business->user;

            if ($user && ! $user->roles()->where('name', 'seller')->exists()) {
                $role = Role::where('name', 'seller')->first();
                if ($role) {
                    $user->roles()->attach($role->id);
                }
            }
        }

        // Case: cabut kepemilikan
        $originalUserId = $business->getOriginal('user_id');
        if ($originalUserId && is_null($business->user_id)) {
            $user = User::find($originalUserId);

            if ($user && $user->hasRole('seller')) {
                $user->removeRole('seller');
            }

            // Optional: ubah is_verified jadi false
            $business->is_verified = false;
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
