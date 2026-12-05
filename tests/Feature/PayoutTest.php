<?php

namespace Tests\Feature;

use App\Enums\PayoutStatus;
use App\Filament\Resources\PayoutResource\Pages\CreatePayout;
use App\Filament\Resources\PayoutResource\Pages\ListPayouts;
use App\Filament\Resources\PayoutResource\Widgets\StoresOwed;
use App\Mail\PayoutSent;
use App\Models\Business;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payout;
use App\Support\SellerBalance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class PayoutTest extends TestCase
{
    /**
     * A charged order (total 26, fee 1 → store earns 25) in the given delivery status.
     */
    private function chargedOrder(Business $business, string $status, float $refund = 0): Order
    {
        $order = Order::factory()->for($business)->create(['delivery_status' => $status]);
        $order->payment->update(['status' => 'paid']);

        if ($refund > 0) {
            $order->refunds()->create(['amount' => $refund]);
        }

        return $order;
    }

    public function test_balance_counts_delivered_orders_minus_refunds_and_payouts(): void
    {
        [, $business] = $this->seller();
        $this->chargedOrder($business, 'delivered');
        $this->chargedOrder($business, 'delivered', refund: 5);
        $this->chargedOrder($business, 'delivered', refund: 30); // fully refunded: earns nothing
        $this->chargedOrder($business, 'on_delivery');
        $this->chargedOrder($business, 'canceled');
        Order::factory()->for($business)->create(['delivery_status' => 'delivered']); // never charged
        Payout::create(['business_id' => $business->id, 'amount' => 10, 'status' => 'paid', 'payout_date' => now()]);
        Payout::create(['business_id' => $business->id, 'amount' => 4, 'status' => 'pending', 'payout_date' => now()]);

        $balance = SellerBalance::for($business);

        $this->assertSame(45.0, $balance->earned);
        $this->assertSame(25.0, $balance->upcoming);
        $this->assertSame(10.0, $balance->paidOut);
        $this->assertSame(4.0, $balance->scheduled);
        $this->assertSame(31.0, $balance->owed());
        $this->assertSame([$business->id => 31.0], SellerBalance::owedByBusiness());
    }

    public function test_seller_saves_bank_details_encrypted_and_sees_them_masked(): void
    {
        [$seller, $business] = $this->seller();

        $this->actingAs($seller)->put(route('dashboard.payouts.details'), ['payout_account_name' => 'Warung Padang', 'payout_bsb' => '06 2000', 'payout_account_number' => '12-34'])
            ->assertSessionHasErrors('payout_account_number');

        $this->put(route('dashboard.payouts.details'), ['payout_account_name' => 'Warung Padang', 'payout_bsb' => '062-000', 'payout_account_number' => '1234 5678'])
            ->assertSessionHasNoErrors();

        $business->refresh();
        $this->assertSame('12345678', $business->payout_account_number);
        $this->assertNotSame('12345678', DB::table('businesses')->where('id', $business->id)->value('payout_account_number'));
        $this->assertArrayNotHasKey('payout_account_number', $business->toArray());

        $this->get(route('dashboard.payouts'))->assertOk()
            ->assertSee('062-000 ••••5678')
            ->assertDontSee('12345678');
    }

    public function test_seller_sees_balance_and_history(): void
    {
        [$seller, $business] = $this->seller();
        $this->chargedOrder($business, 'delivered');
        Payout::create(['business_id' => $business->id, 'amount' => 20, 'status' => 'paid', 'payout_date' => now(), 'reference' => 'TOI-NOV']);

        $this->actingAs($seller)->get(route('dashboard.payouts'))->assertOk()
            ->assertSee('A$5.00', false)
            ->assertSee('Ref TOI-NOV')
            ->assertSee('Add an Australian bank account');
    }

    public function test_marking_a_payout_sent_tells_the_store_once(): void
    {
        Mail::fake();
        [$seller, $business] = $this->seller();
        $payout = Payout::create(['business_id' => $business->id, 'amount' => 25, 'status' => 'pending', 'payout_date' => now()]);
        Mail::assertNothingQueued();

        $this->actingAs($this->admin());
        Livewire::test(ListPayouts::class)
            ->callTableAction('markSent', $payout, ['reference' => 'BANK-123', 'payout_date' => now()->toDateString()])
            ->assertHasNoTableActionErrors();

        $this->assertSame(PayoutStatus::Paid, $payout->fresh()->status);
        $this->assertSame('BANK-123', $payout->fresh()->reference);
        Mail::assertQueued(PayoutSent::class, fn ($mail) => $mail->hasTo($seller->email));
        $this->assertTrue(Notification::where('user_id', $seller->id)->where('title', 'Payout sent')->exists());

        $payout->fresh()->update(['description' => 'November']);
        Mail::assertQueued(PayoutSent::class, 1);
    }

    public function test_admin_sees_stores_owed_and_the_form_suggests_the_balance(): void
    {
        [, $business] = $this->seller();
        $business->forceFill(['payout_account_name' => 'Warung', 'payout_bsb' => '062000', 'payout_account_number' => '123456'])->save();
        $this->chargedOrder($business, 'delivered');
        $this->actingAs($this->admin());

        Livewire::test(StoresOwed::class)->assertCanSeeTableRecords([$business])->assertSee('25.00');

        Livewire::withQueryParams(['business' => $business->id])
            ->test(CreatePayout::class)
            ->assertFormSet(['business_id' => $business->id, 'amount' => '25.00'])
            ->assertSee('Account 123456');

        $this->get(route('filament.admin.resources.payouts.index'))->assertOk();
    }
}
