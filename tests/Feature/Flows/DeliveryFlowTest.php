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

    public function test_accepting_a_delivery_order_requires_choosing_who_delivers(): void
    {
        $order = $this->waitingOrder();

        $this->actingAs($this->seller)->patch(route('dashboard.orders.approve', $order))
            ->assertSessionHasErrors('fulfilled_by');

        $this->assertSame(DeliveryStatus::Waiting, $order->fresh()->delivery_status);
    }

    public function test_seller_delivered_orders_move_through_on_delivery_to_delivered(): void
    {
        $order = $this->waitingOrder();
        $this->actingAs($this->seller)->patch(route('dashboard.orders.approve', $order), ['fulfilled_by' => 'seller']);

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

    public function test_courier_orders_are_assigned_by_admin_and_updated_by_the_partner(): void
    {
        $order = $this->waitingOrder();
        $this->actingAs($this->seller)->patch(route('dashboard.orders.approve', $order), ['fulfilled_by' => 'courier']);

        // The seller no longer drives a courier order.
        $this->patch(route('dashboard.orders.updateStatus', $order), ['delivery_status' => 'on_delivery'])
            ->assertSessionHasErrors('delivery_status');

        $partner = $this->userWithRole('partner');
        $this->actingAs($this->admin());
        Livewire::test(ListOrders::class)
            ->filterTable('needs_courier')
            ->assertCanSeeTableRecords([$order])
            ->callTableAction('assignPartner', $order, ['partner_id' => $partner->id]);

        $this->assertSame(DeliveryStatus::Assigned, $order->fresh()->delivery_status);

        $otherPartner = $this->userWithRole('partner');
        $this->actingAs($otherPartner)->patch(route('partner.orders.status', $order), ['delivery_status' => 'on_delivery'])
            ->assertForbidden();

        $this->actingAs($partner)->patch(route('partner.orders.status', $order), ['delivery_status' => 'on_delivery'])->assertSessionHasNoErrors();
        $this->actingAs($partner)->patch(route('partner.orders.status', $order), ['delivery_status' => 'delivered'])->assertSessionHasNoErrors();

        $this->assertSame(DeliveryStatus::Delivered, $order->fresh()->delivery_status);
    }

    public function test_admins_cannot_delete_orders(): void
    {
        $order = $this->waitingOrder();
        $this->actingAs($this->admin());

        Livewire::test(ListOrders::class)->assertTableBulkActionDoesNotExist(DeleteBulkAction::class);
        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])->assertActionDoesNotExist('delete');
    }
}
