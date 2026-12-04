<?php

namespace Tests;

use App\Models\Business;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RoleSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();

        // Pages use @vite; tests don't need built assets.
        $this->withoutVite();
    }

    protected function userWithRole(string ...$roles): User
    {
        $user = User::factory()->create();

        foreach ($roles as $role) {
            $user->addRole($role);
        }

        return $user;
    }

    protected function customer(): User
    {
        return $this->userWithRole('customer');
    }

    protected function admin(): User
    {
        return $this->userWithRole('superadmin');
    }

    /**
     * A seller together with the approved business they own.
     *
     * @return array{0: User, 1: Business}
     */
    protected function seller(): array
    {
        $user = $this->userWithRole('customer', 'seller');
        $business = Business::factory()->for($user)->create();

        return [$user, $business];
    }
}
