<?php

namespace Tests\Feature;

use App\Filament\Resources\BusinessResource\Pages\EditBusiness;
use App\Models\Business;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Payments\PaymentGateway;
use Livewire\Livewire;
use Tests\Fakes\FakePaymentGateway;
use Tests\TestCase;

/**
 * businesses.is_published: hidden stores keep their data but drop off the
 * public site and take no orders; owner and admins still see the page.
 */
class BusinessVisibilityTest extends TestCase
{
    public function test_hidden_stores_are_left_out_of_the_public_site(): void
    {
        $listed = Business::factory()->create(['name' => 'Warung Terdaftar', 'latitude' => -37.81, 'longitude' => 144.96]);
        $hidden = Business::factory()->create(['name' => 'Warung Tersembunyi', 'is_published' => false, 'latitude' => -37.82, 'longitude' => 144.97]);

        $this->get(route('tokorestoran'))->assertSee($listed->name)->assertDontSee($hidden->name);
        $this->getJson(route('api.map-businesses'))->assertJsonFragment(['name' => $listed->name])->assertJsonMissing(['name' => $hidden->name]);
        $this->get(route('sitemap'))->assertSee($listed->slug)->assertDontSee($hidden->slug);
        $this->get(route('business.show', $hidden->slug))->assertNotFound();
    }

    public function test_owner_and_admins_still_see_a_hidden_store_page(): void
    {
        [$seller, $business] = $this->seller();
        $business->update(['is_published' => false]);

        $this->actingAs($seller)->get(route('business.show', $business->slug))->assertOk()->assertSee('This store is hidden');
        $this->actingAs($this->admin())->get(route('business.show', $business->slug))->assertOk();
        $this->actingAs($this->customer())->get(route('business.show', $business->slug))->assertNotFound();
    }

    public function test_sellers_hide_and_list_their_store(): void
    {
        [$seller, $business] = $this->seller();

        $this->actingAs($seller)->patch(route('dashboard.business.visibility'), ['is_published' => 0])->assertSessionHas('success');
        $this->assertFalse($business->fresh()->is_published);
        $this->get(route('dashboard.business'))->assertSee('Your store is hidden');

        $this->patch(route('dashboard.business.visibility'), ['is_published' => 1]);
        $this->assertTrue($business->fresh()->is_published);
    }

    public function test_admins_toggle_it_in_the_panel(): void
    {
        $business = Business::factory()->create();
        $this->actingAs($this->admin());

        Livewire::test(EditBusiness::class, ['record' => $business->getRouteKey()])
            ->fillForm(['is_published' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($business->fresh()->is_published);
    }

    public function test_hidden_stores_take_no_orders(): void
    {
        $this->app->instance(PaymentGateway::class, new FakePaymentGateway);
        $customer = $this->customer();
        $business = Business::factory()->create(['is_published' => false, 'status_mode' => 'manual_open']);
        $product = Product::factory()->for($business)->create(['is_sell' => true, 'stock' => 10]);

        $this->actingAs($customer)->postJson(route('cart.add'), ['product_id' => $product->id, 'business_id' => $business->id, 'quantity' => 1])
            ->assertStatus(400);

        // A cart filled before the store was hidden can't be checked out.
        $cart = Cart::create(['user_id' => $customer->id, 'business_id' => $business->id]);
        CartItem::factory()->for($cart)->for($product)->create(['quantity' => 1]);

        $this->post(route('checkout.process'), ['business_id' => $business->id, 'delivery_option' => 'pickup'])
            ->assertSessionHasErrors('business');
    }
}
