<?php

namespace Tests\Feature\Payments;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Models\Activity;
use App\Models\Business;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\WebhookEvent;
use Illuminate\Support\Facades\Storage;
use Tests\Fakes\FakePaymentGateway;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    private FakePaymentGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->gateway = new FakePaymentGateway;
        $this->app->instance(PaymentGateway::class, $this->gateway);
    }

    private function unpaidOrder(?User $customer = null): Order
    {
        $payment = Payment::factory()->create(['status' => 'incomplete', 'transaction_id' => 'pi_test']);

        return Order::factory()->for($customer ?? $this->customer())->for($payment)->create();
    }

    public function test_checkout_authorises_the_server_computed_amount(): void
    {
        $customer = $this->customer();
        $business = Business::factory()->create(['supports_pickup' => true]);
        $product = Product::factory()->for($business)->create(['price' => 10, 'stock' => 5]);
        $cart = Cart::factory()->create(['user_id' => $customer->id, 'business_id' => $business->id]);
        CartItem::factory()->for($cart)->for($product)->create(['quantity' => 2, 'unit_price' => 0.01, 'total_price' => 0.02]);

        $this->actingAs($customer)->post(route('checkout.process'), [
            'business_id' => $business->id,
            'delivery_option' => 'pickup',
        ])->assertOk()
            ->assertViewHas('clientSecret', 'pi_fake_1_secret')
            ->assertSee('Card details')
            ->assertSee('Pay A$22.18');

        // subtotal 20 + order fee 1, grossed up for Stripe fees: (21 + 0.30) / (1 - 0.0396)
        $this->assertSame(2218, $this->gateway->authorizations[0]['amount']);
        $this->assertSame('aud', $this->gateway->authorizations[0]['currency']);

        $order = Order::sole();
        $this->assertSame(PaymentStatus::Incomplete, $order->payment->status);
        $this->assertSame('pi_fake_1', $order->payment->transaction_id);
        $this->assertEquals(20, $order->subtotal);
    }

    public function test_success_page_does_not_confirm_an_unpaid_order(): void
    {
        $order = $this->unpaidOrder();

        $this->actingAs($order->user)->get(route('order.success', $order))
            ->assertRedirect(route('orders.index'));

        $this->assertSame(PaymentStatus::Incomplete, $order->payment->fresh()->status);
        $this->assertSame(0, Activity::count());
        $this->assertNull($order->fresh()->invoice_path);
    }

    public function test_success_page_confirms_an_authorised_order_once(): void
    {
        $customer = $this->customer();
        $order = $this->unpaidOrder($customer);
        OrderItem::factory()->for($order)->create();
        $this->gateway->statuses['pi_test'] = 'requires_capture';

        $thisBusinessCart = Cart::factory()->create(['user_id' => $customer->id, 'business_id' => $order->business_id]);
        $otherBusinessCart = Cart::factory()->create(['user_id' => $customer->id]);

        $this->actingAs($customer)->get(route('order.success', $order))->assertOk();
        $this->actingAs($customer)->get(route('order.success', $order))
            ->assertOk()
            ->assertSee('Order placed!')
            ->assertSee($order->order_number)
            ->assertSee('Download invoice');

        $this->assertSame(PaymentStatus::Pending, $order->payment->fresh()->status);
        $this->assertSame(1, Activity::count());
        $this->assertModelMissing($thisBusinessCart);
        $this->assertModelExists($otherBusinessCart);
        Storage::disk('local')->assertExists($order->fresh()->invoice_path);
        Storage::disk('public')->assertMissing($order->fresh()->invoice_path);
    }

    public function test_revisiting_success_does_not_downgrade_a_captured_payment(): void
    {
        $order = Order::factory()->for($this->customer())->create();
        $order->payment->update(['status' => 'paid']);

        $this->actingAs($order->user)->get(route('order.success', $order))->assertOk();

        $this->assertSame(PaymentStatus::Paid, $order->payment->fresh()->status);
    }

    public function test_customers_cannot_open_someone_elses_success_page(): void
    {
        $order = $this->unpaidOrder();

        $this->actingAs($this->customer())->get(route('order.success', $order))->assertForbidden();
    }

    public function test_webhook_rejects_an_invalid_signature(): void
    {
        $this->postJson(route('stripe.webhook'), [], ['Stripe-Signature' => 'forged'])->assertStatus(400);
    }

    public function test_webhook_confirms_an_authorised_payment(): void
    {
        $order = $this->unpaidOrder();
        $this->gateway->statuses['pi_test'] = 'requires_capture';
        $this->gateway->nextWebhook = new WebhookEvent('payment_intent.amount_capturable_updated', 'pi_test');

        $this->postJson(route('stripe.webhook'), [], ['Stripe-Signature' => 'valid'])->assertNoContent();

        $this->assertSame(PaymentStatus::Pending, $order->payment->fresh()->status);
    }

    public function test_webhook_cancellation_closes_the_order(): void
    {
        $order = $this->unpaidOrder();
        $this->gateway->nextWebhook = new WebhookEvent('payment_intent.canceled', 'pi_test');

        $this->postJson(route('stripe.webhook'), [], ['Stripe-Signature' => 'valid'])->assertNoContent();

        $this->assertSame(PaymentStatus::Failed, $order->payment->fresh()->status);
        $this->assertSame(DeliveryStatus::Canceled, $order->fresh()->delivery_status);
    }

    public function test_seller_approval_captures_once_and_reserves_stock(): void
    {
        [$seller, $business] = $this->seller();
        $product = Product::factory()->for($business)->create(['stock' => 5]);
        $order = Order::factory()->for($business)->create();
        OrderItem::factory()->for($order)->for($product)->create(['quantity' => 2]);

        $this->actingAs($seller)->patch(route('dashboard.orders.approve', $order), ['fulfilled_by' => 'seller'])->assertSessionHasNoErrors();
        $this->actingAs($seller)->patch(route('dashboard.orders.approve', $order), ['fulfilled_by' => 'seller'])->assertSessionHasErrors('order');

        $this->assertSame([$order->payment->transaction_id], $this->gateway->captured);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(PaymentStatus::Paid, $order->payment->fresh()->status);
        $this->assertSame(DeliveryStatus::Confirmed, $order->fresh()->delivery_status);
    }

    public function test_seller_approval_without_enough_stock_does_not_capture(): void
    {
        [$seller, $business] = $this->seller();
        $product = Product::factory()->for($business)->create(['stock' => 1]);
        $order = Order::factory()->for($business)->create();
        OrderItem::factory()->for($order)->for($product)->create(['quantity' => 2]);

        $this->actingAs($seller)->patch(route('dashboard.orders.approve', $order), ['fulfilled_by' => 'seller'])->assertSessionHasErrors('stock');

        $this->assertSame([], $this->gateway->captured);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame(PaymentStatus::Pending, $order->payment->fresh()->status);
    }

    public function test_seller_rejection_releases_the_authorisation(): void
    {
        [$seller, $business] = $this->seller();
        $order = Order::factory()->for($business)->create();

        $this->actingAs($seller)->patch(route('dashboard.orders.reject', $order))->assertSessionHasNoErrors();

        $this->assertSame([$order->payment->transaction_id], $this->gateway->canceled);
        $this->assertSame(PaymentStatus::Failed, $order->payment->fresh()->status);
        $this->assertSame(DeliveryStatus::Canceled, $order->fresh()->delivery_status);
    }

    public function test_unpaid_orders_expire_after_a_day(): void
    {
        $stale = $this->unpaidOrder();
        $stale->forceFill(['created_at' => now()->subHours(25)])->save();

        $recent = Order::factory()->create();
        $recent->payment->update(['status' => 'incomplete']);

        $paid = Order::factory()->create(['created_at' => now()->subDays(3)]);

        $this->artisan('orders:expire-unpaid')->assertSuccessful();

        $this->assertSame(DeliveryStatus::Canceled, $stale->fresh()->delivery_status);
        $this->assertSame(['pi_test'], $this->gateway->canceled);
        $this->assertSame(PaymentStatus::Incomplete, $recent->payment->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $paid->payment->fresh()->status);
    }
}
