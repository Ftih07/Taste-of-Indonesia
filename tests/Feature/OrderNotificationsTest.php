<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Filament\Resources\OrderResource\Pages\EditOrder;
use App\Models\Chat;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use Livewire\Livewire;
use Tests\Fakes\FakePaymentGateway;
use Tests\TestCase;

class OrderNotificationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(PaymentGateway::class, new FakePaymentGateway);
    }

    public function test_seller_actions_notify_the_customer_once_in_the_business_chat(): void
    {
        [$seller, $business] = $this->seller();
        $order = Order::factory()->for($business)->create();
        OrderItem::factory()->for($order)->create();

        $this->actingAs($seller)->patch(route('dashboard.orders.approve', $order), ['fulfilled_by' => 'seller'])->assertSessionHasNoErrors();
        $this->actingAs($seller)->patch(route('dashboard.orders.updateStatus', $order), ['delivery_status' => 'on_delivery']);

        $this->assertSame(
            ['Order confirmed', 'Order update'],
            Notification::where('user_id', $order->user_id)->orderBy('id')->pluck('title')->all(),
        );

        $chat = Chat::sole();
        $this->assertSame($business->id, $chat->business_id);
        $this->assertSame([$seller->id], Message::where('chat_id', $chat->id)->distinct()->pluck('sender_id')->all());
        $this->assertSame(2, Message::count());
    }

    public function test_admin_status_changes_come_from_the_support_account_and_reach_the_partner(): void
    {
        $admin = $this->admin();
        $partner = $this->userWithRole('partner');
        $order = Order::factory()->create(['delivery_status' => 'confirmed', 'partner_id' => $partner->id]);

        $this->actingAs($admin);

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->fillForm(['delivery_status' => 'assigned'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(DeliveryStatus::Assigned, $order->fresh()->delivery_status);
        $this->assertSame(1, Notification::where('user_id', $order->user_id)->count());
        $this->assertSame(1, Notification::where('user_id', $partner->id)->count());

        $message = Message::sole();
        $this->assertSame(User::supportAgent()->id, $message->sender_id);
        $this->assertSame('system', $message->type);
    }

    public function test_rejecting_an_authorised_order_notifies_the_customer(): void
    {
        [$seller, $business] = $this->seller();
        $order = Order::factory()->for($business)->create();

        $this->actingAs($seller)->patch(route('dashboard.orders.reject', $order));

        $this->assertSame('Order cancelled', Notification::where('user_id', $order->user_id)->sole()->title);
    }

    public function test_expiring_an_order_that_was_never_paid_is_silent(): void
    {
        $payment = Payment::factory()->create(['status' => 'incomplete']);
        $order = Order::factory()->for($payment)->create(['created_at' => now()->subDays(2)]);

        $this->artisan('orders:expire-unpaid')->assertSuccessful();

        $this->assertSame(DeliveryStatus::Canceled, $order->fresh()->delivery_status);
        $this->assertSame(0, Notification::count());
        $this->assertSame(0, Message::count());
    }
}
