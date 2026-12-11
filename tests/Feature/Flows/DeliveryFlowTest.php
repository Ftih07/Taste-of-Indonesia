<?php

namespace Tests\Feature\Flows;

use App\Enums\DeliveryStatus;
use App\Enums\FulfilledBy;
use App\Filament\Resources\OrderResource\Pages\EditOrder;
use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Models\Business;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use Filament\Tables\Actions\DeleteBulkAction;
use Livewire\Livewire;
use Tests\Fakes\FakePaymentGateway;
use Tests\TestCase;

class DeliveryFlowTest extends TestCase
{
    private User $seller;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(PaymentGateway::class, new FakePaymentGateway);
        [$this->seller, $this->business] = $this->seller();
    }

    private function waitingOrder(string $option = 'delivery'): Order
    {
        $order = Order::factory()->for($this->business)->create(['delivery_option' => $option]);
        OrderItem::factory()->for($order)->create();

        return $order;
    }

    public function test_a_store_without_a_partner_delivers_its_own_orders(): void
    {
        $order = $this->waitingOrder();

        // The seller can no longer ask for a courier.
        $this->actingAs($this->seller)->patch(route('dashboard.orders.approve', $order), ['fulfilled_by' => 'courier'])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(DeliveryStatus::Confirmed, $order->delivery_status);
        $this->assertSame(FulfilledBy::Seller, $order->fulfilled_by);
        $this->assertNull($order->partner_id);
    }

    public function test_seller_delivered_orders_move_through_on_delivery_to_delivered(): void
    {
        $order = $this->waitingOrder();
        $this->actingAs($this->seller)->patch(route('dashboard.orders.approve', $order));

        $this->patch(route('dashboard.orders.updateStatus', $order), ['delivery_status' => 'assigned'])
            ->assertSessionHasErrors('delivery_status');
        $this->patch(route('dashboard.orders.updateStatus', $order), ['delivery_status' => 'on_delivery'])->assertSessionHasNoErrors();
        $this->patch(route('dashboard.orders.updateStatus', $order), ['delivery_status' => 'delivered'])->assertSessionHasNoErrors();

        $this->assertSame(DeliveryStatus::Delivered, $order->fresh()->delivery_status);
        $this->assertSame(FulfilledBy::Seller, $order->fresh()->fulfilled_by);
    }

    public function test_pickup_orders_go_straight_to_collected(): void
    {
        $order = $this->waitingOrder('pickup');
        $this->actingAs($this->seller)->patch(route('dashboard.orders.approve', $order))->assertSessionHasNoErrors();

        $this->patch(route('dashboard.orders.updateStatus', $order), ['delivery_status' => 'on_delivery'])
            ->assertSessionHasErrors('delivery_status');
        $this->patch(route('dashboard.orders.updateStatus', $order), ['delivery_status' => 'delivered'])->assertSessionHasNoErrors();

        $this->assertNull($order->fresh()->fulfilled_by);
    }

    public function test_a_partner_store_hands_delivery_orders_to_its_partner_when_accepted(): void
    {
        $partner = $this->userWithRole('partner');
        $this->business->update(['partner_id' => $partner->id]);
        $order = $this->waitingOrder();

        $this->actingAs($this->seller)->get(route('dashboard.orders.show', $order->id))
            ->assertSee("{$partner->name}, your delivery partner, picks it up", false);
        $this->patch(route('dashboard.orders.approve', $order))->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(DeliveryStatus::Assigned, $order->delivery_status);
        $this->assertSame(FulfilledBy::Courier, $order->fulfilled_by);
        $this->assertSame($partner->id, $order->partner_id);

        // The customer heard "accepted" and then "handed to a delivery partner"; the partner got the job.
        $this->assertDatabaseHas('notifications', ['user_id' => $order->user_id, 'title' => 'Order confirmed']);
        $this->assertDatabaseHas('notifications', ['user_id' => $order->user_id, 'message' => "Order #{$order->order_number} has been handed to a delivery partner."]);
        $this->assertDatabaseHas('notifications', ['user_id' => $partner->id]);
        $this->actingAs($order->user)->get(route('orders.tracking', $order))->assertSee("{$partner->name}</strong> will pick up your order", false);

        // The seller no longer drives it; only its partner does.
        $this->actingAs($this->seller)->patch(route('dashboard.orders.updateStatus', $order), ['delivery_status' => 'on_delivery'])
            ->assertSessionHasErrors('delivery_status');
        $this->actingAs($this->userWithRole('partner'))->patch(route('partner.orders.status', $order), ['delivery_status' => 'on_delivery'])
            ->assertForbidden();

        $this->actingAs($partner)->patch(route('partner.orders.status', $order), ['delivery_status' => 'on_delivery'])->assertSessionHasNoErrors();
        $this->actingAs($partner)->patch(route('partner.orders.status', $order), ['delivery_status' => 'delivered'])->assertSessionHasNoErrors();

        $this->assertSame(DeliveryStatus::Delivered, $order->fresh()->delivery_status);
    }

    public function test_pickup_orders_of_a_partner_store_have_no_courier(): void
    {
        $this->business->update(['partner_id' => $this->userWithRole('partner')->id]);
        $order = $this->waitingOrder('pickup');

        $this->actingAs($this->seller)->patch(route('dashboard.orders.approve', $order))->assertSessionHasNoErrors();

        $this->assertSame(DeliveryStatus::Confirmed, $order->fresh()->delivery_status);
        $this->assertNull($order->fresh()->partner_id);
    }

    public function test_admins_can_hand_a_courier_order_to_another_partner(): void
    {
        $first = $this->userWithRole('partner');
        $second = $this->userWithRole('partner');
        $this->business->update(['partner_id' => $first->id]);
        $order = $this->waitingOrder();
        $this->actingAs($this->seller)->patch(route('dashboard.orders.approve', $order))->assertSessionHasNoErrors();

        $this->actingAs($this->admin());
        Livewire::test(ListOrders::class)
            ->callTableAction('assignPartner', $order->fresh(), ['partner_id' => $second->id])
            ->assertHasNoTableActionErrors();

        $this->assertSame($second->id, $order->fresh()->partner_id);
        $this->assertSame(DeliveryStatus::Assigned, $order->fresh()->delivery_status);
        $this->assertDatabaseHas('notifications', ['user_id' => $second->id, 'title' => 'New delivery']);
    }

    public function test_orders_still_waiting_for_a_courier_can_be_assigned_by_admin(): void
    {
        // Accepted under the old "request a courier" flow, before stores had partners.
        $order = $this->waitingOrder();
        $order->update(['delivery_status' => 'confirmed', 'fulfilled_by' => 'courier']);
        $order->payment->update(['status' => 'paid']);
        $partner = $this->userWithRole('partner');

        $this->actingAs($order->user)->get(route('orders.tracking', $order))->assertSee('choosing a delivery partner');

        $this->actingAs($this->admin());
        Livewire::test(ListOrders::class)
            ->filterTable('needs_courier')
            ->assertCanSeeTableRecords([$order])
            ->callTableAction('assignPartner', $order, ['partner_id' => $partner->id]);

        $this->assertSame(DeliveryStatus::Assigned, $order->fresh()->delivery_status);
        $this->assertSame($partner->id, $order->fresh()->partner_id);
    }

    public function test_admins_cannot_delete_orders(): void
    {
        $order = $this->waitingOrder();
        $this->actingAs($this->admin());

        Livewire::test(ListOrders::class)->assertTableBulkActionDoesNotExist(DeleteBulkAction::class);
        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])->assertActionDoesNotExist('delete');
    }
}
