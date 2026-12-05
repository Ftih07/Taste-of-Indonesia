<?php

namespace Tests\Feature\Flows;

use App\Enums\OrdersActivation;
use App\Filament\Resources\BusinessClaimResource\Pages\ListBusinessClaims;
use App\Models\Business;
use App\Models\BusinessClaim;
use App\Models\Product;
use App\Support\SellerOnboarding;
use Livewire\Livewire;
use Tests\TestCase;

class SellerOnboardingTest extends TestCase
{
    public function test_verifying_a_business_lets_it_sell_straight_away(): void
    {
        $owner = $this->customer();
        $business = Business::factory()->for($owner)->create(['is_verified' => false, 'orders_status' => 'not_requested']);

        $business->update(['is_verified' => true]);

        $this->assertSame(OrdersActivation::Approved, $business->fresh()->orders_status);
        $this->assertTrue($owner->fresh()->hasRole('seller'));
        $this->actingAs($owner->fresh())->get(route('dashboard.orders'))->assertOk()->assertViewIs('dashboard.orders.index');
    }

    public function test_an_admin_pause_survives_re_verification(): void
    {
        $business = Business::factory()->create(['is_verified' => false, 'orders_status' => 'rejected']);

        $business->update(['is_verified' => true]);

        $this->assertSame(OrdersActivation::Rejected, $business->fresh()->orders_status);
    }

    public function test_approving_a_claim_verifies_the_business(): void
    {
        $customer = $this->customer();
        $business = Business::factory()->unowned()->create(['orders_status' => 'not_requested']);
        $claim = BusinessClaim::create(['user_id' => $customer->id, 'business_id' => $business->id]);

        $this->actingAs($this->admin());
        Livewire::test(ListBusinessClaims::class)
            ->callTableAction('Approve', $claim);

        $business->refresh();
        $this->assertSame($customer->id, $business->user_id);
        $this->assertTrue((bool) $business->is_verified);
        $this->assertSame(OrdersActivation::Approved, $business->orders_status);
    }

    public function test_paused_sellers_see_why_instead_of_an_activation_request(): void
    {
        [$seller, $business] = $this->seller();
        $business->update(['orders_status' => 'rejected']);

        $this->actingAs($seller)->get(route('dashboard.orders'))
            ->assertOk()
            ->assertViewIs('dashboard.orders.suspended');
        $this->post('/dashboard/orders/request')->assertStatus(405);
    }

    public function test_new_products_are_on_sale_and_the_checklist_tracks_progress(): void
    {
        [$seller, $business] = $this->seller();
        $business->update(['logo' => null, 'supports_delivery' => false, 'supports_pickup' => false]);

        $this->assertFalse(SellerOnboarding::isComplete($business->fresh()));
        $this->actingAs($seller)->get(route('dashboard'))->assertOk()->assertSee('Get your store ready');

        $this->post(route('dashboard.product.store'), ['name' => 'Rendang', 'price' => 15, 'stock' => 3])->assertRedirect();
        $this->assertTrue(Product::where('name', 'Rendang')->sole()->is_sell);

        $business->update([
            'logo' => 'logos/x.png', 'description' => 'Padang food', 'contact' => [['type' => 'wa', 'details' => '0400']],
            'open_hours' => ['Monday' => '09:00 - 17:00'], 'supports_pickup' => true,
        ]);
        $this->assertFalse(SellerOnboarding::isComplete($business->fresh()));

        $this->put(route('dashboard.payouts.details'), ['payout_account_name' => 'Warung Padang', 'payout_bsb' => '062-000', 'payout_account_number' => '1234 5678'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(SellerOnboarding::isComplete($business->fresh()));
        $this->actingAs($seller->fresh())->get(route('dashboard'))->assertDontSee('Get your store ready');
    }

    public function test_a_business_created_already_verified_can_sell_and_its_owner_is_a_seller(): void
    {
        $owner = $this->customer();

        $business = Business::factory()->create(['user_id' => $owner->id, 'is_verified' => true, 'orders_status' => 'not_requested']);

        $this->assertSame(OrdersActivation::Approved, $business->fresh()->orders_status);
        $this->assertTrue($owner->fresh()->hasRole('seller'));
    }

    public function test_handing_a_verified_business_to_a_new_owner_moves_the_seller_role(): void
    {
        [$oldOwner, $business] = $this->seller();
        $newOwner = $this->customer();

        $business->update(['user_id' => $newOwner->id]);

        $this->assertTrue($newOwner->fresh()->hasRole('seller'));
        $this->assertFalse($oldOwner->fresh()->hasRole('seller'));
    }
}
