<?php

namespace Tests\Feature\Auth;

use App\Models\Business;
use App\Models\User;
use Tests\TestCase;

class ReturnAfterLoginTest extends TestCase
{
    public function test_signing_in_returns_to_the_page_you_came_from(): void
    {
        $business = Business::factory()->create();
        $user = User::factory()->create(['password' => 'secret123']);
        $user->addRole('customer');
        $store = route('business.show', $business->slug);

        $this->get($store)->assertOk();
        $this->get(route('login'))->assertOk();

        $this->post(route('login'), ['username' => $user->email, 'password' => 'secret123'])->assertRedirect($store);
    }

    public function test_auth_pages_are_not_remembered_as_the_page_to_return_to(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);
        $user->addRole('customer');

        $this->get(route('register'));
        $this->get(route('login'));

        $this->post(route('login'), ['username' => $user->email, 'password' => 'secret123'])->assertRedirect(route('home'));
    }
}
