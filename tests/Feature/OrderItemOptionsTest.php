<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductOption;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderItemOptionsTest extends TestCase
{
    public function test_new_lines_use_the_stored_names_and_prices(): void
    {
        $item = OrderItem::factory()->create(['options' => [
            ['group_id' => 1, 'group_name' => 'Level', 'selected' => [['id' => 999, 'name' => 'Pedas', 'price' => 0.5]]],
        ]]);

        $this->assertSame([['group_name' => 'Level', 'items' => [['name' => 'Pedas', 'price' => 0.5]]]], $item->options_for_view);
    }

    public function test_legacy_double_encoded_lines_look_names_up_and_skip_deleted_options(): void
    {
        $option = ProductOption::factory()->create(['name' => 'Telur', 'price' => 2]);
        $order = Order::factory()->create();
        $id = DB::table('order_items')->insertGetId([
            'order_id' => $order->id, 'product_id' => OrderItem::factory()->create()->product_id,
            'quantity' => 1, 'unit_price' => 10, 'total_price' => 12,
            'options' => json_encode(json_encode([['group_name' => 'Extra', 'selected' => [['id' => $option->id, 'price' => 2], ['id' => 424242]]]])),
        ]);

        $this->assertSame(
            [['group_name' => 'Extra', 'items' => [['name' => 'Telur', 'price' => 2.0]]]],
            OrderItem::find($id)->options_for_view,
        );
    }

    public function test_order_pages_show_the_options(): void
    {
        $customer = $this->customer();
        [$seller, $business] = $this->seller();
        $order = Order::factory()->for($customer)->for($business)->create();
        OrderItem::factory()->for($order)->create(['options' => [
            ['group_name' => 'Level', 'selected' => [['id' => 1, 'name' => 'Extra pedas', 'price' => 0.5]]],
        ]]);

        $this->actingAs($customer)->get(route('orders.tracking', $order))->assertOk()->assertSee('Extra pedas');
        $this->actingAs($seller)->get(route('dashboard.orders.show', $order->id))->assertOk()->assertSee('Extra pedas');
    }
}
