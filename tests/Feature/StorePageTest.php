<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\Testimonial;
use Tests\TestCase;

class StorePageTest extends TestCase
{
    public function test_old_menu_url_redirects_to_the_menu_tab(): void
    {
        $business = Business::factory()->create();

        $this->get("/business/{$business->slug}/menu")
            ->assertStatus(301)
            ->assertRedirect(route('business.show', $business->slug).'#menu');
    }

    public function test_menu_data_comes_from_the_server_with_plain_text_descriptions(): void
    {
        $business = Business::factory()->create();
        $product = Product::factory()->for($business)->create(['name' => 'Soto Ayam', 'price' => 14.5, 'desc' => '<p>Chicken&nbsp;soup<br>with turmeric</p>']);
        $group = ProductOptionGroup::factory()->for($business)->create(['name' => 'Spice', 'is_required' => true]);
        ProductOption::factory()->for($group, 'group')->create(['name' => 'Hot', 'price' => 1]);
        $product->optionGroups()->attach($group);
        Product::factory()->for($business)->create(['name' => 'Sold out', 'stock' => 0]);

        $menu = $this->get(route('business.show', $business->slug))->assertOk()->viewData('menu');

        $soto = $menu->firstWhere('name', 'Soto Ayam');
        $this->assertSame(14.5, $soto['price']);
        $this->assertSame('Chicken soup with turmeric', $soto['description']);
        $this->assertTrue($soto['groups'][0]['required']);
        $this->assertFalse($menu->firstWhere('name', 'Sold out')['available']);
    }

    public function test_ordering_state_explains_why_a_store_cannot_take_orders(): void
    {
        $notSelling = Business::factory()->create(['is_verified' => false, 'orders_status' => 'not_requested']);
        $noDelivery = Business::factory()->create(['supports_delivery' => false, 'supports_pickup' => false]);
        $closed = Business::factory()->create(['status_mode' => 'manual_closed']);
        $open = Business::factory()->create();

        $this->get(route('business.show', $notSelling->slug))->assertSee("doesn't take online orders");
        $this->get(route('business.show', $noDelivery->slug))->assertSee("isn't set up");
        $this->get(route('business.show', $closed->slug))->assertSee('Closed right now');
        $this->get(route('business.show', $open->slug))->assertSee('Order from the menu')->assertViewHas('ordering', ['available' => true, 'message' => null]);
    }

    public function test_reviews_show_their_source_and_structured_data_is_present(): void
    {
        $business = Business::factory()->create(['name' => 'Warung Enak']);
        Testimonial::factory()->for($business)->create(['order_id' => Order::factory(), 'rating' => 5]);
        Testimonial::factory()->for($business)->create(['user_id' => null, 'publishedAtDate' => '2024-01-01', 'rating' => 3]);

        $this->get(route('business.show', $business->slug))
            ->assertOk()
            ->assertSee('Verified purchase')
            ->assertSee('Google review')
            ->assertSee('"@type":"AggregateRating","ratingValue":4', false)
            ->assertViewHas('ratingCount', 2);
    }
}
