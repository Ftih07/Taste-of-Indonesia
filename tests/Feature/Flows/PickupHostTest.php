<?php

namespace Tests\Feature\Flows;

use App\Enums\DeliveryStatus;
use App\Mail\Orders\PickupAtYourStore;
use App\Models\Business;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\Mail;
use Tests\Fakes\FakePaymentGateway;
use Tests\TestCase;

/**
 * A virtual store (e.g. an Indonesian partner's goods) whose orders are
 * collected at a physical store in Australia: the host store is told and
 * hands the order over from its "Pickups here" page.
 */
class PickupHostTest extends TestCase
{
    private User $virtualSeller;

    private Business $virtual;

    private User $hostSeller;

    private Business $host;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->app->instance(PaymentGateway::class, new FakePaymentGateway);

        [$this->virtualSeller, $this->virtual] = $this->seller();
        $this->virtual->update(['is_virtual' => true, 'supports_delivery' => false, 'name' => 'Martabak Malam']);
        [$this->hostSeller, $this->host] = $this->seller();
        $this->virtual->pickupLocations()->attach($this->host->id);
    }

    private function pickupOrder(string $status = 'confirmed', string $payment = 'paid'): Order
    {
        $order = Order::factory()->for($this->virtual)
            ->for(Payment::factory()->status($payment))
            ->create(['delivery_option' => 'pickup', 'pickup_business_id' => $this->host->id, 'delivery_status' => $status]);
        OrderItem::factory()->for($order)->create(['product_name' => 'Martabak manis']);

        return $order;
    }

    public function test_the_host_store_hears_about_an_accepted_pickup(): void
    {
        $order = $this->pickupOrder('waiting', 'pending');

        $this->actingAs($this->virtualSeller)->patch(route('dashboard.orders.approve', $order))->assertSessionHasNoErrors();

        $this->assertSame(1, Notification::where('user_id', $this->hostSeller->id)->where('title', 'Pickup coming to your store')->count());
        Mail::assertQueued(PickupAtYourStore::class, fn (PickupAtYourStore $mail) => $mail->hasTo($this->hostSeller->email));
    }

    public function test_the_host_sees_accepted_pickups_without_prices_and_hands_them_over(): void
    {
        $order = $this->pickupOrder();
        $notYetAccepted = $this->pickupOrder('waiting', 'pending');

        $this->actingAs($this->hostSeller)->get(route('dashboard.pickups'))
            ->assertOk()
            ->assertSee('Pickups here')
            ->assertSee('#'.$order->order_number)
            ->assertSee('Martabak manis')
            ->assertSee('from Martabak Malam')
            ->assertDontSee('#'.$notYetAccepted->order_number)
            ->assertDontSee('A$');

        $this->patch(route('dashboard.pickups.collected', $order))->assertSessionHasNoErrors();

        $this->assertSame(DeliveryStatus::Delivered, $order->fresh()->delivery_status);
        $this->assertSame(1, Notification::where('user_id', $this->virtualSeller->id)->where('title', 'Order collected')->count());
        $this->get(route('dashboard.pickups', ['tab' => 'collected']))->assertSee('#'.$order->order_number);
    }

    public function test_only_the_host_can_hand_an_order_over_and_only_once_accepted(): void
    {
        [$otherSeller] = $this->seller();
        $order = $this->pickupOrder();
        $waiting = $this->pickupOrder('waiting', 'pending');

        $this->actingAs($otherSeller)->patch(route('dashboard.pickups.collected', $order))->assertForbidden();

        $this->actingAs($this->hostSeller)->patch(route('dashboard.pickups.collected', $waiting))->assertSessionHasErrors('order');
        $this->assertSame(DeliveryStatus::Waiting, $waiting->fresh()->delivery_status);
    }

    public function test_the_host_is_told_when_an_accepted_pickup_is_cancelled(): void
    {
        $order = $this->pickupOrder();

        $order->update(['delivery_status' => DeliveryStatus::Canceled->value]);

        $this->assertSame(1, Notification::where('user_id', $this->hostSeller->id)->where('title', 'Pickup cancelled')->count());
    }

    public function test_the_menu_item_shows_only_for_pickup_locations(): void
    {
        $this->actingAs($this->hostSeller)->get(route('dashboard.orders'))->assertSee(route('dashboard.pickups'));
        $this->actingAs($this->virtualSeller)->get(route('dashboard.orders'))->assertDontSee(route('dashboard.pickups'));
    }
}
