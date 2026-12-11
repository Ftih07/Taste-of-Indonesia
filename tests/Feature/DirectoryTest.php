<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Testimonial;
use App\Models\Type;
use Tests\TestCase;

class DirectoryTest extends TestCase
{
    public function test_filters_by_type_city_keyword_and_online_ordering(): void
    {
        $restaurant = Type::factory()->create(['title' => 'Restaurant']);
        $shop = Type::factory()->create(['title' => 'Shop']);
        Business::factory()->for($restaurant)->create(['name' => 'Warung Melbourne', 'city' => 'Melbourne']);
        Business::factory()->for($shop)->create(['name' => 'Toko Sydney', 'city' => 'Sydney']);
        Business::factory()->for($restaurant)->create(['name' => 'Listing Only', 'city' => 'Sydney', 'is_verified' => false, 'orders_status' => 'not_requested']);
        Business::factory()->for($restaurant)->create(['name' => 'No Delivery Set', 'city' => 'Perth', 'supports_delivery' => false, 'supports_pickup' => false]);

        $names = fn (array $query) => $this->get(route('tokorestoran', $query))->assertOk()->viewData('businesses')->pluck('name')->sort()->values()->all();

        $this->assertSame(['Listing Only', 'No Delivery Set', 'Warung Melbourne'], $names(['type' => 'restaurant']));
        $this->assertSame(['Listing Only', 'Toko Sydney'], $names(['city' => 'Sydney']));
        $this->assertSame(['Toko Sydney'], $names(['keyword' => 'toko']));
        $this->assertSame(['Toko Sydney', 'Warung Melbourne'], $names(['orders_online' => 1]));
    }

    public function test_online_ordering_badge_matches_the_store_page(): void
    {
        $notSetUp = Business::factory()->create(['supports_delivery' => false, 'supports_pickup' => false]);

        $this->assertFalse($notSetUp->takes_online_orders);
        // The card badge is absolutely positioned on the image; the intro text has its own example badge.
        $this->get(route('tokorestoran'))->assertDontSee('badge absolute', false);
    }

    public function test_results_are_paginated_and_show_ratings(): void
    {
        Business::factory()->count(14)->create();
        $rated = Business::factory()->create(['name' => 'AAA Rated']);
        Testimonial::factory()->for($rated)->create(['rating' => 4]);

        $response = $this->get(route('tokorestoran', ['sort' => 'rating']))->assertOk();

        $this->assertSame(12, $response->viewData('businesses')->count());
        $this->assertSame(15, $response->viewData('businesses')->total());
        $response->assertSee('AAA Rated')->assertSee('4.0');
    }
}
