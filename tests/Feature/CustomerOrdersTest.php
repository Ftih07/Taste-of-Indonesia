<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Models\Business;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\OrderStatusFlow;
use Tests\TestCase;

class CustomerOrdersTest extends TestCase
{
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->customer = $this->customer();
    }

    private function order(array $attributes = [], string $payment = 'pending'): Order
    {
        $order = Order::factory()
            ->for($this->customer)
            ->for(Payment::factory()->status($payment))
            ->create($attributes);
        OrderItem::factory()->for($order)->create();

        return $order;
    }

    public function test_unpaid_orders_are_hidden_and_stats_cover_every_page(): void
    {
        foreach (range(1, 10) as $i) {
            $this->order(['delivery_status' => 'waiting']);
        }
        $this->order(['delivery_status' => 'delivered'], 'paid');
        $hidden = $this->order([], 'incomplete');

        $this->actingAs($this->customer)->get(route('orders.index'))
            ->assertOk()
            ->assertDontSee($hidden->order_number)
            ->assertViewHas('stats', fn (array $stats) => $stats['pending'] === 10 && $stats['delivered'] === 1)
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 11);
    }

    public function test_filters_are_validated_and_applied(): void
    {
        $paid = $this->order(['delivery_status' => 'confirmed'], 'paid');
        $pending = $this->order();

        $this->actingAs($this->customer)->get(route('orders.index', ['payment_status' => 'pending']))
            ->assertOk()
            ->assertSee($pending->order_number)
            ->assertDontSee($paid->order_number);

        $this->get(route('orders.index', ['status' => 'not-a-status']))->assertSessionHasErrors('status');
    }

    public function test_delivered_orders_offer_a_review_once(): void
    {
        $open = $this->order(['delivery_status' => 'delivered'], 'paid');
        $reviewed = $this->order(['delivery_status' => 'delivered'], 'paid');
        Testimonial::create(['order_id' => $reviewed->id, 'business_id' => $reviewed->business_id, 'user_id' => $this->customer->id, 'name' => 'x', 'description' => 'Great', 'rating' => 5]);

        $this->actingAs($this->customer)->get(route('orders.index'))
            ->assertOk()
            ->assertSeeInOrder(['Give Review', 'Share Your Experience', $open->order_number])
            ->assertSee('Already Reviewed');
    }

    public function test_customers_without_orders_see_the_empty_state(): void
    {
        $this->actingAs($this->customer)->get(route('orders.index'))->assertOk()->assertSee('No Orders Yet');
    }

    public function test_pickup_tracking_has_no_courier_steps_and_links_the_store_phone(): void
    {
        $business = Business::factory()->create(['contact' => [['type' => 'telp', 'details' => '+61 3 9000 1234']]]);
        $order = $this->order(['delivery_option' => 'pickup', 'business_id' => $business->id, 'delivery_status' => 'confirmed'], 'paid');

        $this->actingAs($this->customer)->get(route('orders.tracking', $order))
            ->assertOk()
            ->assertSee('Picked Up')
            ->assertDontSee('On Delivery')
            ->assertSee('tel:+61390001234', false);
    }

    public function test_other_customers_cannot_track_the_order(): void
    {
        $order = $this->order();

        $this->actingAs($this->customer())->get(route('orders.tracking', $order))->assertForbidden();
    }

    public function test_timeline_depends_on_how_the_order_is_fulfilled(): void
    {
        $values = fn (Order $order) => OrderStatusFlow::values(OrderStatusFlow::timeline($order));

        $this->assertSame(['waiting', 'confirmed', 'delivered'], $values(new Order(['delivery_option' => 'pickup'])));
        $this->assertSame(['waiting', 'confirmed', 'on_delivery', 'delivered'], $values(new Order(['delivery_option' => 'delivery', 'fulfilled_by' => 'seller'])));
        $this->assertContains(DeliveryStatus::Assigned->value, $values(new Order(['delivery_option' => 'delivery', 'fulfilled_by' => 'courier'])));
    }
}
