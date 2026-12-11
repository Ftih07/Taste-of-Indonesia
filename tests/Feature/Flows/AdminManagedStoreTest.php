<?php

namespace Tests\Feature\Flows;

use App\Enums\DeliveryStatus;
use App\Enums\FulfilledBy;
use App\Enums\OrdersActivation;
use App\Filament\Resources\BusinessResource\Pages\EditBusiness;
use App\Filament\Resources\BusinessResource\Pages\ListBusinesses;
use App\Filament\Resources\OrderResource\Pages\ViewOrder;
use App\Mail\Orders\NewOrderForStore;
use App\Models\Business;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Fakes\FakePaymentGateway;
use Tests\TestCase;

/**
 * Stores without an owner that the admins run (typically a delivery
 * partner's own store): they sell, the admins accept their orders, and
 * nobody can claim them.
 */
class AdminManagedStoreTest extends TestCase
{
    private FakePaymentGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gateway = new FakePaymentGateway;
        $this->app->instance(PaymentGateway::class, $this->gateway);
    }

    public function test_turning_it_on_lets_an_unowned_store_sell(): void
    {
        $store = Business::factory()->unowned()->create(['orders_status' => OrdersActivation::NotRequested]);
        $this->actingAs($this->admin());

        Livewire::test(EditBusiness::class, ['record' => $store->getRouteKey()])
            ->fillForm(['managed_by_admin' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $store->refresh();
        $this->assertTrue((bool) $store->is_verified);
        $this->assertTrue($store->takes_online_orders);
    }

    public function test_removing_the_owner_keeps_an_admin_managed_store_selling(): void
    {
        [$seller, $store] = $this->seller();
        $store->update(['managed_by_admin' => true]);

        $store->update(['user_id' => null]);

        $store->refresh();
        $this->assertTrue((bool) $store->is_verified);
        $this->assertSame(OrdersActivation::Approved, $store->orders_status);
        $this->assertFalse($seller->fresh()->hasRole('seller'));
    }

    public function test_admins_are_told_about_its_new_orders(): void
    {
        Mail::fake();
        Storage::fake('local');
        $admin = $this->admin();
        $otherAdmin = $this->userWithRole('admin');
        $store = Business::factory()->create(['user_id' => null, 'managed_by_admin' => true]);
        $customer = $this->customer();
        $order = Order::factory()->for($store)->for($customer)
            ->for(Payment::factory()->state(['status' => 'incomplete', 'transaction_id' => 'pi_admin_store']))
            ->create();
        OrderItem::factory()->for($order)->create();
        $this->gateway->statuses['pi_admin_store'] = 'requires_capture';

        $this->actingAs($customer)->get(route('order.success', $order))->assertOk();

        foreach ([$admin, $otherAdmin] as $user) {
            $this->assertSame(1, Notification::where('user_id', $user->id)->where('title', 'New order for '.$store->name)->count());
            Mail::assertQueued(NewOrderForStore::class, fn (NewOrderForStore $mail) => $mail->hasTo($user->email) && $mail->forAdmin);
        }
        Mail::assertQueued(NewOrderForStore::class, 2);
    }

    public function test_stores_with_an_owner_do_not_bother_the_admins(): void
    {
        Mail::fake();
        Storage::fake('local');
        $admin = $this->admin();
        [$seller, $store] = $this->seller();
        $customer = $this->customer();
        $order = Order::factory()->for($store)->for($customer)
            ->for(Payment::factory()->state(['status' => 'incomplete', 'transaction_id' => 'pi_owned_store']))
            ->create();
        OrderItem::factory()->for($order)->create();
        $this->gateway->statuses['pi_owned_store'] = 'requires_capture';

        $this->actingAs($customer)->get(route('order.success', $order))->assertOk();

        $this->assertSame(0, Notification::where('user_id', $admin->id)->count());
        Mail::assertQueued(NewOrderForStore::class, fn (NewOrderForStore $mail) => $mail->hasTo($seller->email) && ! $mail->forAdmin);
        Mail::assertQueued(NewOrderForStore::class, 1);
    }

    public function test_an_admin_accepts_from_the_order_page_and_it_goes_to_the_partner(): void
    {
        $partner = $this->userWithRole('partner');
        $store = Business::factory()->create(['user_id' => null, 'managed_by_admin' => true, 'partner_id' => $partner->id]);
        $order = Order::factory()->for($store)->create(['delivery_option' => 'delivery']);
        OrderItem::factory()->for($order)->create();
        $this->actingAs($this->admin());

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertActionVisible('accept')
            ->callAction('accept');

        $order->refresh();
        $this->assertSame(DeliveryStatus::Assigned, $order->delivery_status);
        $this->assertSame(FulfilledBy::Courier, $order->fulfilled_by);
        $this->assertSame($partner->id, $order->partner_id);
    }

    public function test_it_can_not_be_claimed(): void
    {
        $customer = $this->customer();
        $managed = Business::factory()->create(['user_id' => null, 'managed_by_admin' => true, 'name' => 'Toko Milik Partner']);
        $listing = Business::factory()->unowned()->create(['name' => 'Warung Belum Diklaim']);

        $this->actingAs($customer)->get(route('business.claim'))
            ->assertSee($listing->name)
            ->assertDontSee($managed->name);

        $this->post(route('business.claim.store'), ['business_id' => $managed->id])
            ->assertSessionHas('error');
        $this->assertDatabaseMissing('business_claims', ['business_id' => $managed->id]);
    }

    public function test_admins_hand_an_unowned_store_to_an_account_without_a_store(): void
    {
        $store = Business::factory()->create(['user_id' => null, 'managed_by_admin' => true]);
        $customer = $this->customer();
        $this->actingAs($this->admin());

        Livewire::test(ListBusinesses::class)
            ->callTableAction('assignOwner', $store, data: ['user_id' => $customer->id])
            ->assertHasNoTableActionErrors();

        $store->refresh();
        $this->assertSame($customer->id, $store->user_id);
        $this->assertFalse($store->managed_by_admin);
        $this->assertTrue($customer->fresh()->hasRole('seller'));
        $this->assertSame(1, Notification::where('user_id', $customer->id)->count());
    }

    public function test_an_account_owns_one_store_at_most(): void
    {
        [$seller] = $this->seller();
        $store = Business::factory()->unowned()->create();
        $this->actingAs($this->admin());

        Livewire::test(ListBusinesses::class)
            ->callTableAction('assignOwner', $store, data: ['user_id' => $seller->id])
            ->assertHasTableActionErrors(['user_id']);

        $this->assertNull($store->fresh()->user_id);
    }
}
