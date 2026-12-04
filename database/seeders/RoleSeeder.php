<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Roles used by the application. Idempotent so it can run on an
     * existing database.
     */
    public const ROLES = [
        'customer' => 'Default role for users',
        'seller' => 'Can manage a store',
        'partner' => 'Delivery partner assigned to orders',
        'courier' => 'Handles deliveries',
        'admin' => 'Has admin access',
        'superadmin' => 'Full access to system',
    ];

    public function run(): void
    {
        foreach (self::ROLES as $name => $description) {
            Role::firstOrCreate(['name' => $name], ['description' => $description]);
        }
    }
}
