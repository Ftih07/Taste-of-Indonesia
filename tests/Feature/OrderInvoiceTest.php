<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderInvoiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_only_the_buyer_the_store_and_admins_can_open_an_invoice(): void
    {
        [$seller, $business] = $this->seller();
        $buyer = $this->customer();
        $order = Order::factory()->for($business)->for($buyer)->create(['invoice_path' => 'invoices/Invoice-A.pdf']);
        Storage::disk('local')->put('invoices/Invoice-A.pdf', '%PDF-1.4 test');

        $this->assertSame(route('orders.invoice', $order), $order->invoice_url);

        $this->actingAs($buyer)->get($order->invoice_url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($seller)->get($order->invoice_url)->assertOk();
        $this->actingAs($this->admin())->get($order->invoice_url)->assertOk();

        $this->actingAs($this->customer())->get($order->invoice_url)->assertForbidden();
        $this->actingAs($this->seller()[0])->get($order->invoice_url)->assertForbidden();
        $this->actingAs($this->userWithRole('partner'))->get($order->invoice_url)->assertForbidden();

        auth()->logout();
        $this->get($order->invoice_url)->assertRedirect(route('login'));
    }

    public function test_an_old_public_invoice_is_moved_to_private_storage_on_first_download(): void
    {
        $buyer = $this->customer();
        $order = Order::factory()->for($buyer)->create(['invoice_path' => 'invoices/Invoice-OLD.pdf']);
        Storage::disk('public')->put('invoices/Invoice-OLD.pdf', '%PDF-1.4 old');

        $this->actingAs($buyer)->get(route('orders.invoice', $order))->assertOk();

        Storage::disk('local')->assertExists('invoices/Invoice-OLD.pdf');
        Storage::disk('public')->assertMissing('invoices/Invoice-OLD.pdf');
    }

    public function test_a_missing_invoice_is_rebuilt_for_paid_orders_only(): void
    {
        $buyer = $this->customer();
        $paid = Order::factory()->for($buyer)->create();
        OrderItem::factory()->for($paid)->create();
        $unpaid = Order::factory()->for($buyer)->for(Payment::factory()->status('incomplete'))->create();

        $this->actingAs($buyer)->get(route('orders.invoice', $paid))->assertOk();
        Storage::disk('local')->assertExists($paid->fresh()->invoice_path);

        $this->actingAs($buyer)->get(route('orders.invoice', $unpaid))->assertNotFound();
    }

    public function test_the_command_moves_every_public_invoice(): void
    {
        Storage::disk('public')->put('invoices/Invoice-1.pdf', 'a');
        Storage::disk('public')->put('invoices/Invoice-2.pdf', 'b');

        $this->artisan('invoices:make-private')->expectsOutput('Moved 2 invoice(s) to private storage.')->assertSuccessful();

        Storage::disk('local')->assertExists(['invoices/Invoice-1.pdf', 'invoices/Invoice-2.pdf']);
        $this->assertSame([], Storage::disk('public')->files('invoices'));
    }
}
