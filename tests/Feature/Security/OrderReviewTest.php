<?php

namespace Tests\Feature\Security;

use App\Models\Business;
use App\Models\Order;
use Tests\TestCase;

class OrderReviewTest extends TestCase
{
    public function test_customer_can_review_their_delivered_order(): void
    {
        $customer = $this->customer();
        $order = Order::factory()->for($customer)->create(['delivery_status' => 'delivered']);

        $this->actingAs($customer)->post(route('partner.orders.review.store'), [
            'order_id' => $order->id,
            'business_id' => Business::factory()->create()->id, // ignored
            'rating' => 5,
            'description' => 'Enak sekali',
        ])->assertRedirect();

        $this->assertDatabaseHas('testimonials', [
            'order_id' => $order->id,
            'business_id' => $order->business_id,
            'user_id' => $customer->id,
        ]);
    }

    public function test_cannot_review_someone_elses_order(): void
    {
        $order = Order::factory()->create(['delivery_status' => 'delivered']);

        $this->actingAs($this->customer())->post(route('partner.orders.review.store'), [
            'order_id' => $order->id,
            'rating' => 1,
            'description' => 'Fake review',
        ])->assertNotFound();

        $this->assertDatabaseCount('testimonials', 0);
    }

    public function test_cannot_review_an_order_that_is_not_delivered(): void
    {
        $customer = $this->customer();
        $order = Order::factory()->for($customer)->create(['delivery_status' => 'waiting']);

        $this->actingAs($customer)->post(route('partner.orders.review.store'), [
            'order_id' => $order->id,
            'rating' => 5,
            'description' => 'Too early',
        ])->assertRedirect();

        $this->assertDatabaseCount('testimonials', 0);
    }
}
