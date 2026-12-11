<?php

namespace Tests\Feature\Flows;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Models\Activity;
use App\Models\Notification;
use App\Models\Order;
use App\Services\Payments\PaymentGateway;
use Tests\Fakes\FakePaymentGateway;
use Tests\TestCase;

class OrderAcceptDeadlineTest extends TestCase
{
    private FakePaymentGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gateway = new FakePaymentGateway;
        $this->app->instance(PaymentGateway::class, $this->gateway);
        config(['marketplace.accept_within_hours' => 12]);
    }

    public function test_orders_the_store_ignores_are_cancelled_and_the_card_released(): void
    {
        [$seller, $business] = $this->seller();
        $stale = Order::factory()->for($business)->create(['created_at' => now()->subHours(13)]);
        $fresh = Order::factory()->for($business)->create(['created_at' => now()->subHours(2)]);
        $accepted = Order::factory()->for($business)->create(['created_at' => now()->subDay(), 'delivery_status' => 'confirmed']);
        $accepted->payment->update(['status' => 'paid']);

        $this->artisan('orders:expire-unaccepted')->assertSuccessful();

        $this->assertSame(DeliveryStatus::Canceled, $stale->fresh()->delivery_status);
        $this->assertSame(PaymentStatus::Failed, $stale->payment->fresh()->status);
        $this->assertSame([$stale->payment->transaction_id], $this->gateway->canceled);

        $this->assertSame(DeliveryStatus::Waiting, $fresh->fresh()->delivery_status);
        $this->assertSame(DeliveryStatus::Confirmed, $accepted->fresh()->delivery_status);

        $this->assertTrue(Notification::where('user_id', $seller->id)->where('title', 'Order expired')->exists());
        $this->assertTrue(Notification::where('user_id', $stale->user_id)->where('title', 'Order cancelled')->exists());
        $this->assertSame(1, Activity::where('title', 'Order expired')->count());
    }

    public function test_a_hold_stripe_already_dropped_still_closes_the_order(): void
    {
        $order = Order::factory()->create(['created_at' => now()->subDays(8)]);
        $this->app->instance(PaymentGateway::class, new class extends FakePaymentGateway
        {
            public function cancel(string $paymentId): void
            {
                $this->statuses[$paymentId] = 'canceled';

                throw new \RuntimeException('This PaymentIntent is already canceled.');
            }
        });

        $this->artisan('orders:expire-unaccepted')->assertSuccessful();

        $this->assertSame(DeliveryStatus::Canceled, $order->fresh()->delivery_status);
    }

    public function test_one_payment_stripe_cannot_find_does_not_stop_the_others(): void
    {
        $unknown = Order::factory()->create(['created_at' => now()->subDays(2)]);
        $stale = Order::factory()->create(['created_at' => now()->subDay()]);
        $unknownId = $unknown->payment->transaction_id;

        // e.g. orders imported from another Stripe account: every call about them fails.
        $gateway = new class($unknownId) extends FakePaymentGateway
        {
            public function __construct(private string $unknownId) {}

            public function cancel(string $paymentId): void
            {
                $paymentId === $this->unknownId ? throw new \RuntimeException('No such payment_intent') : parent::cancel($paymentId);
            }

            public function status(string $paymentId): string
            {
                return $paymentId === $this->unknownId ? throw new \RuntimeException('No such payment_intent') : parent::status($paymentId);
            }
        };
        $this->app->instance(PaymentGateway::class, $gateway);

        $this->artisan('orders:expire-unaccepted')->assertSuccessful();

        $this->assertSame(DeliveryStatus::Canceled, $stale->fresh()->delivery_status);
        $this->assertSame(DeliveryStatus::Waiting, $unknown->fresh()->delivery_status);
    }

    public function test_seller_and_customer_see_the_deadline(): void
    {
        [$seller, $business] = $this->seller();
        $order = Order::factory()->for($business)->create(['created_at' => now()]);
        $deadline = $order->acceptDeadline()->timezone(config('marketplace.timezone'))->format('D j M, H:i');

        $this->actingAs($seller)->get(route('dashboard.orders.show', $order->id))->assertSee('Accept by')->assertSee($deadline);
        $this->actingAs($order->user)->get(route('orders.tracking', $order))->assertSee($deadline);

        $order->update(['delivery_status' => 'confirmed']);
        $this->assertNull($order->fresh()->acceptDeadline());
    }

    public function test_the_check_runs_every_fifteen_minutes(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('orders:expire-unaccepted')->assertSuccessful();
    }
}
