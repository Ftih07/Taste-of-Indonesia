<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Order;
use App\Models\User;
use Tests\TestCase;

class PartnerPortalTest extends TestCase
{
    private User $courier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->courier = $this->userWithRole('partner');
    }

    private function delivery(array $attributes = []): Order
    {
        $order = Order::factory()->create([
            'partner_id' => $this->courier->id,
            'fulfilled_by' => 'courier',
            'delivery_status' => 'assigned',
            ...$attributes,
        ]);
        $order->payment->update(['status' => 'paid']);

        return $order;
    }

    public function test_login_page_uses_the_public_layout(): void
    {
        $this->get(route('partner.login'))->assertOk()->assertSee('Courier sign in')->assertDontSee('bootstrap', false);
    }

    public function test_deliveries_are_split_into_active_and_delivered(): void
    {
        $active = $this->delivery();
        $done = $this->delivery(['delivery_status' => 'delivered']);
        Order::factory()->create(['delivery_status' => 'assigned']); // someone else's

        $response = $this->actingAs($this->courier)->get(route('partner.orders.index'))->assertOk()
            ->assertSee('#'.$active->order_number)->assertDontSee('#'.$done->order_number);

        $this->assertSame(['active' => 1, 'delivered' => 1, 'all' => 2], $response->viewData('counts'));
        $this->get(route('partner.orders.index', ['tab' => 'delivered']))->assertSee('#'.$done->order_number);
        $this->get(route('partner.orders.index'))->assertSee(route('partner.logout'), false);
    }

    public function test_delivery_page_shows_where_to_collect_and_not_the_sellers_money(): void
    {
        $store = Business::factory()->create(['name' => 'Warung Sari', 'address' => '12 Swanston St, Melbourne']);
        $order = $this->delivery(['business_id' => $store->id, 'order_fee' => 1.23]);

        $this->actingAs($this->courier)->get(route('partner.orders.show', $order->id))
            ->assertOk()
            ->assertSee('Warung Sari')
            ->assertSee('12 Swanston St, Melbourne')
            ->assertSee('Picked up, on my way')
            ->assertDontSee('payout')
            ->assertDontSee('1.23');
    }

    public function test_virtual_store_orders_are_collected_from_the_pickup_location(): void
    {
        $kitchen = Business::factory()->create(['name' => 'Dapur Bersama', 'address' => '5 Kitchen Lane']);
        $order = $this->delivery(['pickup_business_id' => $kitchen->id]);

        $this->actingAs($this->courier)->get(route('partner.orders.show', $order->id))->assertSee('Dapur Bersama')->assertSee('5 Kitchen Lane');
    }

    public function test_chat_opens_inside_the_portal(): void
    {
        $this->actingAs($this->courier)->get(route('chat.partner'))->assertOk()->assertSee('Courier portal');
    }
}
