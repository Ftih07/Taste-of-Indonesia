<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Idempotent, so it can run on an existing database.
        foreach (RoleName::cases() as $role) {
            Role::firstOrCreate(['name' => $role->value], ['description' => $role->description()]);
        }
    }
}
