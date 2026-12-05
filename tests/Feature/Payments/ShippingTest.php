<?php

namespace Tests\Feature\Payments;

use App\Models\Business;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\Http;
use Tests\Fakes\FakePaymentGateway;
use Tests\TestCase;

class ShippingTest extends TestCase
{
    private User $customer;

    private FakePaymentGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = $this->customer();
        $this->gateway = new FakePaymentGateway;
        $this->app->instance(PaymentGateway::class, $this->gateway);
    }

    private function fakeDistance(int $metres): void
    {
        config(['services.google_maps.key' => 'test-key']);
        Http::fake(['maps.googleapis.com/*' => Http::response([
            'rows' => [['elements' => [['distance' => ['value' => $metres]]]]],
        ])]);
    }

    private function cartFor(Business $business, array $product = [], int $quantity = 1): Cart
    {
        $cart = Cart::factory()->create(['user_id' => $this->customer->id, 'business_id' => $business->id]);
        $item = Product::factory()->for($business)->create(array_merge(['price' => 10, 'stock' => 10], $product));
        CartItem::factory()->for($cart)->for($item)->create(['quantity' => $quantity, 'unit_price' => 10, 'total_price' => 10 * $quantity]);

        return $cart;
    }

    private function preview(Business $business, string $option = 'delivery')
    {
        return $this->actingAs($this->customer)->postJson(route('shipping.calculate'), [
            'business_id' => $business->id,
            'shipping_lat' => -37.81,
            'shipping_lng' => 144.96,
            'delivery_option' => $option,
        ]);
    }

    public function test_per_km_fees_round_up_to_whole_units(): void
    {
        $this->fakeDistance(7300);
        $perKm = Business::factory()->create(['shipping_type' => 'per_km', 'per_km_rate' => 1.5, 'per_km_unit' => 2]);
        $flatPlus = Business::factory()->create(['shipping_type' => 'flat_plus_per_km', 'flat_rate' => 5, 'per_km_rate' => 1.5, 'per_km_unit' => 2]);

        // 7.3 km / 2 km units = 4 units
        $this->preview($perKm)->assertOk()->assertJson(['distance_km' => 7.3, 'delivery_fee' => 6]);
        $this->preview($flatPlus)->assertOk()->assertJson(['delivery_fee' => 11]);
    }

    public function test_pickup_preview_matches_what_checkout_charges(): void
    {
        $business = Business::factory()->create(['supports_pickup' => true]);
        $this->cartFor($business);

        $this->preview($business, 'pickup')->assertOk()->assertJson(['delivery_fee' => 0]);

        $this->post(route('checkout.process'), ['business_id' => $business->id, 'delivery_option' => 'pickup'])->assertOk();
        $this->assertEquals(0, Order::sole()->delivery_fee);
    }

    public function test_checkout_page_shows_the_order_and_pickup_totals(): void
    {
        $business = Business::factory()->create(['supports_pickup' => true, 'supports_delivery' => true]);
        $this->cartFor($business, ['name' => 'Rendang Sapi'], 2);

        $this->actingAs($this->customer)->get(route('checkout.show', $business->id))
            ->assertOk()
            ->assertSee('Rendang Sapi')
            ->assertSee('Delivered to your address')
            ->assertSee('Collect it from the store')
            ->assertSee('Continue to payment')
            ->assertViewHas('pickupTotals', fn (array $totals) => $totals['subtotal'] == 20 && $totals['delivery_fee'] == 0);
    }

    public function test_delivery_preview_grand_total_is_the_amount_charged(): void
    {
        $this->fakeDistance(4000);
        $business = Business::factory()->create(['supports_delivery' => true, 'shipping_type' => 'flat', 'flat_rate' => 5]);
        $this->cartFor($business);

        $total = $this->preview($business)->assertOk()->json('totals.total');

        $this->post(route('checkout.process'), [
            'business_id' => $business->id,
            'delivery_option' => 'delivery',
            'shipping_address' => '1 Collins St, Melbourne',
            'shipping_lat' => -37.81,
            'shipping_lng' => 144.96,
        ])->assertOk();

        $this->assertSame((int) round($total * 100), $this->gateway->authorizations[0]['amount']);
    }

    public function test_distance_lookup_failure_is_a_validation_error_not_a_500(): void
    {
        config(['services.google_maps.key' => 'test-key']);
        Http::fake(['maps.googleapis.com/*' => Http::response(['rows' => [['elements' => [['status' => 'NOT_FOUND']]]]])]);
        $business = Business::factory()->create(['shipping_type' => 'per_km']);
        $this->cartFor($business);

        $this->preview($business)->assertUnprocessable()->assertJsonStructure(['error']);

        $this->post(route('checkout.process'), [
            'business_id' => $business->id,
            'delivery_option' => 'delivery',
            'shipping_address' => '1 Collins St',
            'shipping_lat' => -37.81,
            'shipping_lng' => 144.96,
        ])->assertSessionHasErrors('shipping_address');
        $this->assertSame(0, Order::count());
    }

    public function test_distances_are_cached_between_preview_and_checkout(): void
    {
        $this->fakeDistance(3000);
        $business = Business::factory()->create();

        $this->preview($business)->assertOk();
        $this->preview($business)->assertOk();

        Http::assertSentCount(1);
    }

    public function test_virtual_store_delivery_without_a_location_is_rejected(): void
    {
        $business = Business::factory()->create(['is_virtual' => true]);
        $this->cartFor($business);

        $this->actingAs($this->customer)
            ->post(route('checkout.process'), ['business_id' => $business->id, 'delivery_option' => 'delivery'])
            ->assertSessionHasErrors('shipping_lat');
    }

    public function test_virtual_store_pickup_must_use_one_of_its_locations(): void
    {
        $virtual = Business::factory()->create(['is_virtual' => true, 'supports_pickup' => true]);
        $linked = Business::factory()->create(['address' => '5 Pickup Lane']);
        $unrelated = Business::factory()->create();
        $virtual->pickupLocations()->attach($linked);
        $this->cartFor($virtual);

        $this->actingAs($this->customer)->post(route('checkout.process'), [
            'business_id' => $virtual->id, 'delivery_option' => 'pickup', 'pickup_business_id' => $unrelated->id,
        ])->assertSessionHasErrors('pickup_business_id');

        $this->post(route('checkout.process'), [
            'business_id' => $virtual->id, 'delivery_option' => 'pickup', 'pickup_business_id' => $linked->id,
        ])->assertOk();

        $order = Order::sole();
        $this->assertSame($linked->id, $order->pickup_business_id);
        $this->assertSame('5 Pickup Lane', $order->shipping_address);
    }

    public function test_products_with_a_max_distance_cannot_be_sent_further(): void
    {
        $this->fakeDistance(12000);
        $business = Business::factory()->create();
        $this->cartFor($business, ['max_distance' => 10]);

        $this->actingAs($this->customer)->post(route('checkout.process'), [
            'business_id' => $business->id,
            'delivery_option' => 'delivery',
            'shipping_address' => '1 Far Rd',
            'shipping_lat' => -38.5,
            'shipping_lng' => 145.5,
        ])->assertSessionHasErrors('shipping_address');
    }

    public function test_shipping_cost_uses_the_larger_of_actual_and_volumetric_weight(): void
    {
        $business = Business::factory()->create(['supports_pickup' => true, 'price_per_kg' => 3]);
        // 500 g each, 10x10x60 cm = 6000 cm³ = 1 kg volumetric each; two of them
        $this->cartFor($business, ['weight' => 500, 'length' => 10, 'width' => 10, 'height' => 60], quantity: 2);

        $this->actingAs($this->customer)
            ->post(route('checkout.process'), ['business_id' => $business->id, 'delivery_option' => 'pickup'])
            ->assertOk();

        $order = Order::sole();
        $this->assertEquals(1.0, $order->total_weight_actual);
        $this->assertEquals(2.0, $order->chargeable_weight);
        $this->assertEquals(6.00, $order->shipping_cost);
        $this->assertEquals(27.00, $order->total_price); // 20 + 6 shipping + 1 fee
        $this->assertEquals(2.0, $order->items->sole()->weight_volumetric);
    }

    public function test_without_a_maps_key_distance_is_estimated_from_the_suburb(): void
    {
        config(['services.google_maps.key' => null]);
        Http::fake();
        // Store in the CBD; Footscray is ~5.8 km in a straight line, ×1.3 for roads.
        $business = Business::factory()->create(['latitude' => -37.8136, 'longitude' => 144.9631, 'shipping_type' => 'per_km', 'per_km_rate' => 1, 'per_km_unit' => 1]);

        $response = $this->actingAs($this->customer)->postJson(route('shipping.calculate'), [
            'business_id' => $business->id, 'shipping_lat' => -37.8, 'shipping_lng' => 144.9, 'delivery_option' => 'delivery',
        ])->assertOk();

        $this->assertEqualsWithDelta(7.4, $response->json('distance_km'), 0.2);
        Http::assertNothingSent();
    }

    public function test_without_a_maps_key_checkout_offers_a_suburb_picker(): void
    {
        config(['services.google_maps.key' => null]);
        $business = Business::factory()->create(['supports_delivery' => true]);
        $this->cartFor($business);

        $this->actingAs($this->customer)->get(route('checkout.show', $business->id))
            ->assertOk()
            ->assertSee('Choose a suburb')
            ->assertSee('Footscray VIC 3011')
            ->assertDontSee('maps.googleapis.com/maps/api/js?key=test', false);

        config(['services.google_maps.key' => 'test-key']);
        $this->get(route('checkout.show', $business->id))->assertDontSee('Choose a suburb')->assertSee('Start typing your address');
    }
}
