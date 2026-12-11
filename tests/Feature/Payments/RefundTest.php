<?php

namespace Tests\Feature\Payments;

use App\Actions\Orders\OrderStateException;
use App\Actions\Orders\RefundOrder;
use App\Enums\PaymentStatus;
use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Mail\Orders\OrderRefunded;
use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\WebhookEvent;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Fakes\FakePaymentGateway;
use Tests\TestCase;

class RefundTest extends TestCase
{
    private FakePaymentGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gateway = new FakePaymentGateway;
        $this->app->instance(PaymentGateway::class, $this->gateway);
        Mail::fake();
    }

    private function chargedOrder(array $attributes = []): Order
    {
        $order = Order::factory()->create(['delivery_status' => 'confirmed', ...$attributes]);
        $order->payment->update(['status' => PaymentStatus::Paid, 'transaction_id' => 'pi_paid_'.$order->id]);

        return $order->fresh();
    }

    public function test_admin_refunds_part_of_an_order_and_the_customer_is_emailed(): void
    {
        $order = $this->chargedOrder();
        $admin = $this->admin();

        $this->actingAs($admin);
        Livewire::test(ListOrders::class)
            ->callTableAction('refund', $order, ['amount' => '5.50', 'reason' => 'Missing sambal'])
            ->assertHasNoTableActionErrors();

        $this->assertSame([['payment' => 'pi_paid_'.$order->id, 'amount' => 550, 'key' => "order-{$order->id}-refund-0-550"]], $this->gateway->refunds);
        $refund = $order->refunds()->sole();
        $this->assertSame('5.50', $refund->amount);
        $this->assertSame('Missing sambal', $refund->reason);
        $this->assertSame($admin->id, $refund->refunded_by);

        $order = $order->fresh();
        $this->assertSame(2736 - 550, $order->refundableCents());
        $this->assertSame(19.5, $order->sellerPayout()); // 26 - 1 fee - 5.50 refund
        $this->assertSame(PaymentStatus::Paid, $order->payment->status);

        Mail::assertQueued(OrderRefunded::class, fn ($mail) => $mail->hasTo($order->user->email) && $mail->refund->is($refund));
        $this->assertTrue(Notification::where('user_id', $order->user_id)->where('title', 'Refund on its way')->exists());
    }

    public function test_a_refund_cannot_exceed_what_is_left(): void
    {
        $order = $this->chargedOrder();
        $refunds = app(RefundOrder::class);

        $refunds->handle($order, 2000);

        $this->expectException(OrderStateException::class);
        $refunds->handle($order, 800); // only 736 left
    }

    public function test_orders_that_were_not_charged_cannot_be_refunded(): void
    {
        $order = Order::factory()->create(); // authorised, not captured

        $this->expectException(OrderStateException::class);
        app(RefundOrder::class)->handle($order);
    }

    public function test_cancelling_a_charged_order_refunds_the_rest_automatically(): void
    {
        $order = $this->chargedOrder();
        app(RefundOrder::class)->handle($order, 1000, 'Partial');

        $order->update(['delivery_status' => 'canceled']);

        $this->assertSame([1000, 1736], array_column($this->gateway->refunds, 'amount'));
        $order = $order->fresh();
        $this->assertTrue($order->isFullyRefunded());
        $this->assertSame(0.0, $order->sellerPayout());
        Mail::assertQueued(OrderRefunded::class, 1); // the cancellation email covers the automatic one

        $this->actingAs($order->user)->get(route('orders.tracking', $order))
            ->assertSee('was refunded to your card')
            ->assertSee('−A$17.36', false);
    }

    public function test_a_failed_automatic_refund_keeps_the_order_cancelled_and_alerts_support(): void
    {
        $this->admin(); // the support account
        $order = $this->chargedOrder();
        $this->gateway->failRefunds = true;

        $order->update(['delivery_status' => 'canceled']);

        $this->assertSame('canceled', $order->fresh()->delivery_status->value);
        $this->assertSame(0, $order->refunds()->count());
        $this->assertTrue(Notification::where('user_id', User::supportAgent()->id)->where('title', 'Refund failed')->exists());
    }

    public function test_refunds_made_in_stripe_are_recorded_once(): void
    {
        $order = $this->chargedOrder();
        app(RefundOrder::class)->handle($order, 500);
        $this->gateway->nextWebhook = new WebhookEvent('charge.refunded', 'pi_paid_'.$order->id, amountRefunded: 1200);

        $this->postJson(route('stripe.webhook'), [], ['Stripe-Signature' => 'valid'])->assertNoContent();
        $this->postJson(route('stripe.webhook'), [], ['Stripe-Signature' => 'valid'])->assertNoContent();

        $this->assertSame(['5.00', '7.00'], $order->refunds()->orderBy('id')->pluck('amount')->all());
        $this->assertSame('Refunded in Stripe', $order->refunds()->latest('id')->first()->reason);
    }

    public function test_the_seller_sees_the_refund_and_the_reduced_payout(): void
    {
        [$seller, $business] = $this->seller();
        $order = $this->chargedOrder(['business_id' => $business->id]);
        app(RefundOrder::class)->handle($order, 300, 'Late delivery');

        $this->actingAs($seller)->get(route('dashboard.orders.show', $order->id))
            ->assertSee('Late delivery')
            ->assertSee('A$22.00', false);
    }
}
