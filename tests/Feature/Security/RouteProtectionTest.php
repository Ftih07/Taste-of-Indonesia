<?php

namespace Tests\Feature\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RouteProtectionTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function signedInRoutes(): array
    {
        return [
            'orders' => ['get', '/orders'],
            'cart' => ['get', '/cart'],
            'notifications' => ['get', '/notifications'],
            'profile edit' => ['get', '/profile/edit'],
            'profile update' => ['post', '/profile/update'],
            'order review' => ['post', '/partner/orders/review'],
            'seller dashboard' => ['get', '/dashboard'],
            'seller export' => ['get', '/dashboard/export'],
            'delete business' => ['delete', '/dashboard'],
        ];
    }

    #[DataProvider('signedInRoutes')]
    public function test_guests_are_redirected_to_login_instead_of_erroring(string $method, string $url): void
    {
        $this->{$method}($url)->assertRedirect(route('testimonial.login'));
    }

    public function test_customers_cannot_reach_seller_only_routes(): void
    {
        $this->actingAs($this->customer());

        $this->get('/dashboard/export')->assertRedirect(route('home'));
        $this->delete('/dashboard')->assertRedirect(route('home'));
    }

    public function test_sellers_can_export_their_own_revenue(): void
    {
        [$seller] = $this->seller();

        $this->actingAs($seller)->get('/dashboard/export')->assertOk()->assertDownload();
    }

    public function test_removed_routes_that_pointed_at_missing_views_return_404(): void
    {
        $this->get('/show')->assertNotFound();
        $this->get('/tokorestoran')->assertNotFound();
    }
}
