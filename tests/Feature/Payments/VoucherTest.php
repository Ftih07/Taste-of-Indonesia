<?php

namespace Tests\Feature\Payments;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\VoucherResource\Pages\CreateVoucher;
use App\Filament\Resources\VoucherResource\Pages\ListVouchers;
use App\Models\Business;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Fakes\FakePaymentGateway;
use Tests\TestCase;

/**
 * Discount vouchers: typed at checkout, checked on the server, the store
 * bears the discount (lower total_price, lower payout).
 */
class VoucherTest extends TestCase
{
    private FakePaymentGateway $gateway;

    private User $customer;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->gateway = new FakePaymentGateway;
        $this->app->instance(PaymentGateway::class, $this->gateway);

        $this->customer = $this->customer();
        $this->business = Business::factory()->create(['supports_pickup' => true, 'status_mode' => 'manual_open']);
        $this->fillCart();
    }

    /** A$20 of items (2 × A$10). */
    private function fillCart(): void
    {
        $product = Product::factory()->for($this->business)->create(['price' => 10, 'stock' => 50]);
        $cart = Cart::firstOrCreate(['user_id' => $this->customer->id, 'business_id' => $this->business->id]);
        CartItem::factory()->for($cart)->for($product)->create(['quantity' => 2, 'unit_price' => 10, 'total_price' => 20]);
    }

    private function voucher(array $attributes = []): Voucher
    {
        $voucher = Voucher::factory()->create(['code' => 'HEMAT10', ...$attributes]);
        $voucher->businesses()->attach($this->business);

        return $voucher;
    }

    private function checkout(?string $code)
    {
        return $this->actingAs($this->customer)->post(route('checkout.process'), array_filter([
            'business_id' => $this->business->id,
            'delivery_option' => 'pickup',
            'voucher_code' => $code,
        ]));
    }

    /** A placed (authorised) order that used the voucher. */
    private function usedBy(User $user, Voucher $voucher): Order
    {
        return Order::factory()->for($user)->for($this->business)->for(Payment::factory()->status('pending'))
            ->create(['voucher_id' => $voucher->id, 'voucher_code' => $voucher->code, 'discount' => 2]);
    }

    public function test_a_percentage_voucher_lowers_the_charge_and_the_store_payout(): void
    {
        $this->voucher(['discount_value' => 10]);

        $this->checkout('hemat10')->assertOk()->assertSee('Voucher HEMAT10');

        $order = Order::sole();
        $this->assertEquals(20, $order->subtotal);
        $this->assertEquals(2, $order->discount);
        $this->assertSame('HEMAT10', $order->voucher_code);
        // 20 − 2 + 1 order fee = 19 ; payout = 19 − 1 = 18
        $this->assertEquals(19, $order->total_price);
        $this->assertSame(18.0, $order->sellerPayout());
        // grossed up for card fees: (19 + 0.30) / (1 − 0.0396)
        $this->assertSame(2010, $this->gateway->authorizations[0]['amount']);
        $this->assertSame('HEMAT10', $this->gateway->authorizations[0]['metadata']['voucher']);
    }

    public function test_caps_and_fixed_amounts(): void
    {
        $capped = Voucher::factory()->make(['discount_value' => 50, 'max_discount' => 5]);
        $this->assertSame(500, $capped->discountCents(2000));

        $fixed = Voucher::factory()->fixed(30)->make();
        $this->assertSame(2000, $fixed->discountCents(2000)); // never more than the subtotal
    }

    public function test_the_checkout_preview_applies_and_reports_problems(): void
    {
        $this->voucher(['discount_value' => 25, 'name' => 'Welcome offer']);

        $this->actingAs($this->customer)->postJson(route('checkout.voucher'), ['business_id' => $this->business->id, 'voucher_code' => ' hemat10 '])
            ->assertOk()
            ->assertJsonPath('voucher.code', 'HEMAT10')
            ->assertJsonPath('voucher.name', 'Welcome offer')
            ->assertJsonPath('voucher.discount', 5)
            ->assertJsonPath('pickup_totals.discount', 5)
            ->assertJsonPath('pickup_totals.subtotal', 20);

        $this->postJson(route('checkout.voucher'), ['business_id' => $this->business->id, 'voucher_code' => 'NOPE'])
            ->assertStatus(422)
            ->assertJsonPath('error', "We don't recognise that voucher code.");
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function unusable(): array
    {
        return [
            'inactive' => [['is_active' => false], "We don't recognise that voucher code."],
            'not started' => [['starts_at' => now()->addDay()], 'This voucher starts on'],
            'expired' => [['ends_at' => now()->subMinute()], 'This voucher has expired.'],
            'subtotal too low' => [['min_subtotal' => 25], 'at least A$25.00'],
        ];
    }

    /**
     * @dataProvider unusable
     */
    public function test_unusable_vouchers_are_refused(array $attributes, string $message): void
    {
        $this->voucher($attributes);

        $this->checkout('HEMAT10')->assertSessionHasErrors('voucher_code');
        $this->assertStringContainsString($message, session('errors')->first('voucher_code'));
        $this->assertSame(0, Order::count());
        $this->assertSame([], $this->gateway->authorizations);
    }

    public function test_only_the_chosen_stores_accept_it(): void
    {
        Voucher::factory()->create(['code' => 'LAIN'])->businesses()->attach(Business::factory()->create());

        $this->checkout('LAIN')->assertSessionHasErrors(['voucher_code' => "This voucher can't be used at {$this->business->name}."]);
    }

    public function test_per_customer_and_total_limits(): void
    {
        $voucher = $this->voucher(['per_customer_limit' => 1, 'usage_limit' => 2]);
        $this->usedBy($this->customer, $voucher);

        $this->checkout('HEMAT10')->assertSessionHasErrors(['voucher_code' => "You've already used this voucher."]);

        $this->usedBy($this->customer(), $voucher);
        $other = $this->customer();
        $this->customer = $other;
        $this->fillCart();
        $this->checkout('HEMAT10')->assertSessionHasErrors(['voucher_code' => 'This voucher has been fully used.']);
    }

    public function test_cancelled_and_abandoned_orders_free_the_use(): void
    {
        $voucher = $this->voucher();
        $this->usedBy($this->customer, $voucher)->update(['delivery_status' => DeliveryStatus::Canceled->value]);
        Order::factory()->for($this->customer)->for($this->business)->for(Payment::factory()->status('incomplete'))
            ->create(['voucher_id' => $voucher->id]);

        $this->checkout('HEMAT10')->assertOk();
    }

    public function test_two_checkouts_racing_for_the_last_use_charge_only_one(): void
    {
        $this->voucher(['per_customer_limit' => 1]);
        $this->checkout('HEMAT10')->assertOk();
        $this->checkout('HEMAT10')->assertOk(); // second tab: the first isn't paid yet
        [$first, $second] = Order::orderBy('id')->get()->all();
        $this->gateway->statuses[$first->payment->transaction_id] = 'requires_capture';
        $this->gateway->statuses[$second->payment->transaction_id] = 'requires_capture';

        $this->get(route('order.success', $first))->assertOk();
        $this->get(route('order.success', $second))->assertRedirect(route('orders.index'))
            ->assertSessionHas('error', fn (string $message) => str_contains($message, 'Voucher HEMAT10 was used up'));

        $this->assertSame(PaymentStatus::Pending, $first->fresh()->payment->status);
        $this->assertSame(DeliveryStatus::Canceled, $second->fresh()->delivery_status);
        $this->assertContains($second->payment->transaction_id, $this->gateway->canceled);
    }

    public function test_customers_see_the_voucher_on_their_order(): void
    {
        $this->voucher();
        $this->checkout('HEMAT10');
        $order = Order::sole();

        $this->get(route('orders.tracking', $order))->assertOk()->assertSee('Voucher HEMAT10')->assertSee('−A$2.00', false);
    }

    public function test_admins_create_vouchers_for_stores(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateVoucher::class)
            ->fillForm([
                'code' => 'selamatdatang',
                'name' => 'Welcome offer',
                'discount_type' => 'fixed',
                'discount_value' => 5,
                'per_customer_limit' => 1,
                'businesses' => [$this->business->id],
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $voucher = Voucher::sole();
        $this->assertSame('SELAMATDATANG', $voucher->code);
        $this->assertSame('A$5.00 off', $voucher->summary());
        $this->assertTrue($voucher->businesses->first()->is($this->business));
    }

    public function test_used_vouchers_can_not_be_deleted(): void
    {
        $voucher = $this->voucher();
        $this->usedBy($this->customer, $voucher);
        $this->actingAs($this->admin());

        Livewire::test(ListVouchers::class)->callTableAction('delete', $voucher);

        $this->assertModelExists($voucher);
    }
}
