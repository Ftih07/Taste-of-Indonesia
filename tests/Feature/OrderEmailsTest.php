<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Mail\Orders\DeliveryAssigned;
use App\Mail\Orders\NewOrderForStore;
use App\Mail\Orders\OrderReceived;
use App\Mail\Orders\OrderStatusUpdated;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Services\Payments\PaymentGateway;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Fakes\FakePaymentGateway;
use Tests\TestCase;

class OrderEmailsTest extends TestCase
{
    private FakePaymentGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('local');
        $this->gateway = new FakePaymentGateway;
        $this->app->instance(PaymentGateway::class, $this->gateway);
    }

    public function test_a_paid_order_emails_the_store_and_sends_the_customer_a_receipt(): void
    {
        [$seller, $business] = $this->seller();
        $customer = $this->customer();
        $order = Order::factory()->for($business)->for($customer)
            ->for(Payment::factory()->state(['status' => 'incomplete', 'transaction_id' => 'pi_mail']))
            ->create(['total_price' => 26, 'order_fee' => 1]);
        OrderItem::factory()->for($order)->create(['product_name' => 'Rendang | <b>special</b>', 'note' => 'Extra sambal']);
        $this->gateway->statuses['pi_mail'] = 'requires_capture';

        $this->actingAs($customer)->get(route('order.success', $order))->assertOk();
        $this->actingAs($customer)->get(route('order.success', $order))->assertOk(); // second visit sends nothing

        Mail::assertQueued(NewOrderForStore::class, 1);
        Mail::assertQueued(NewOrderForStore::class, function (NewOrderForStore $mail) use ($seller) {
            $html = $mail->render();

            return $mail->hasTo($seller->email)
                && str_contains($html, 'A$25.00')                 // payout
                && str_contains($html, 'Extra sambal')            // the customer's note
                && str_contains($html, 'Rendang / &lt;b&gt;special&lt;/b&gt;') // escaped, table-safe
                && str_contains($html, 'cancelled automatically');
        });
        Mail::assertQueued(OrderReceived::class, function (OrderReceived $mail) use ($customer, $order) {
            return $mail->hasTo($customer->email)
                && $mail->hasAttachment(Attachment::fromStorageDisk('local', $order->fresh()->invoice_path)->as("Invoice-{$order->order_number}.pdf")->withMime('application/pdf'));
        });
        $this->assertTrue(Notification::where('user_id', $seller->id)->where('title', 'New order')->exists());
    }

    public function test_customers_get_emails_for_the_steps_that_matter(): void
    {
        [$seller, $business] = $this->seller();
        $order = Order::factory()->for($business)->create(['delivery_option' => 'delivery']);

        $order->update(['delivery_status' => 'confirmed']);
        $order->update(['delivery_status' => 'on_delivery']);
        $order->update(['delivery_status' => 'delivered']);

        foreach ([DeliveryStatus::Confirmed, DeliveryStatus::OnDelivery, DeliveryStatus::Delivered] as $status) {
            Mail::assertQueued(OrderStatusUpdated::class, fn (OrderStatusUpdated $mail) => $mail->status === $status && $mail->hasTo($order->user->email));
        }
        Mail::assertQueued(OrderStatusUpdated::class, 3);
        Mail::assertQueued(OrderStatusUpdated::class, fn ($mail) => $mail->status === DeliveryStatus::Delivered && str_contains($mail->render(), 'Leave a review'));
    }

    public function test_the_courier_is_emailed_when_assigned_and_no_customer_email_for_that_step(): void
    {
        $partner = $this->userWithRole('partner');
        $order = Order::factory()->create(['delivery_status' => 'confirmed', 'fulfilled_by' => 'courier']);

        $order->update(['partner_id' => $partner->id, 'delivery_status' => 'assigned']);

        Mail::assertQueued(DeliveryAssigned::class, fn (DeliveryAssigned $mail) => $mail->hasTo($partner->email) && str_contains($mail->render(), $order->shipping_address));
        Mail::assertNotQueued(OrderStatusUpdated::class);
    }

    public function test_the_cancellation_email_says_whether_the_card_was_charged(): void
    {
        $released = Order::factory()->for(Payment::factory()->status('failed'))->create();
        $charged = Order::factory()->for(Payment::factory()->status('paid'))->create();

        $this->assertStringContainsString('not charged', (new OrderStatusUpdated($released, DeliveryStatus::Canceled))->render());
        $this->assertStringContainsString('so we\'re refunding it', (new OrderStatusUpdated($charged, DeliveryStatus::Canceled))->render());

        $charged->refunds()->create(['amount' => $charged->gross_price]);
        $this->assertStringContainsString('refunded in full', (new OrderStatusUpdated($charged->fresh(), DeliveryStatus::Canceled))->render());
    }
}
