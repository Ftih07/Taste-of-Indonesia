<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Filament\Facades\Filament;
use Tests\TestCase;

/**
 * Every page renders: catches breakage from framework upgrades and refactors.
 */
class SmokeTest extends TestCase
{
    public function test_public_pages_render(): void
    {
        $business = Business::factory()->create();
        Product::factory()->for($business)->create();

        foreach (['/', '/store-and-restaurant', '/news', '/prosperity-expo', '/testimonial/login',
            '/testimonial/register', '/partner/login', "/business/{$business->slug}",
            "/business/{$business->slug}/menu", '/api/nearby-businesses'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_every_admin_panel_page_renders(): void
    {
        $order = Order::factory()->create();
        OrderItem::factory()->for($order)->create();

        $this->actingAs($this->admin());

        $urls = [];
        foreach (Filament::getPanel('admin')->getResources() as $resource) {
            $urls[] = $resource::getUrl('index');
        }
        foreach (Filament::getPanel('admin')->getPages() as $page) {
            $urls[] = $page::getUrl();
        }

        $this->assertNotEmpty($urls);

        foreach (array_unique($urls) as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_seller_dashboard_pages_render(): void
    {
        [$seller] = $this->seller();

        $this->actingAs($seller);

        foreach (['/dashboard', '/dashboard/business', '/dashboard/product', '/dashboard/orders',
            '/dashboard/testimonial', '/dashboard/dashboard/orders/shipping', '/chat/seller', '/notifications'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_customer_pages_render(): void
    {
        $this->actingAs($this->customer());

        foreach (['/orders', '/chat/customer', '/notifications', '/profile/edit', '/register-business', '/claim-business'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
