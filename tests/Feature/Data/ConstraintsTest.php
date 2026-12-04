<?php

namespace Tests\Feature\Data;

use App\Models\Business;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Database\UniqueConstraintViolationException;
use Tests\TestCase;

class ConstraintsTest extends TestCase
{
    public function test_a_customer_has_one_cart_per_business(): void
    {
        $customer = $this->customer();
        $business = Business::factory()->create();
        Cart::factory()->create(['user_id' => $customer->id, 'business_id' => $business->id]);

        $this->expectException(UniqueConstraintViolationException::class);
        Cart::factory()->create(['user_id' => $customer->id, 'business_id' => $business->id]);
    }

    public function test_adding_to_cart_reuses_the_existing_cart(): void
    {
        $customer = $this->customer();
        $product = Product::factory()->create();

        foreach ([1, 2] as $attempt) {
            $this->actingAs($customer)->postJson('/cart/add', [
                'product_id' => $product->id,
                'business_id' => $product->business_id,
                'quantity' => 1,
            ])->assertOk();
        }

        $this->assertSame(1, Cart::count());
    }

    public function test_menu_marks_products_from_this_business_cart_only(): void
    {
        $customer = $this->customer();
        $other = Product::factory()->create();
        $here = Product::factory()->create();

        foreach ([$other, $here] as $product) {
            $this->actingAs($customer)->postJson('/cart/add', [
                'product_id' => $product->id, 'business_id' => $product->business_id, 'quantity' => 1,
            ])->assertOk();
        }

        $this->get(route('business.menu', $here->business->slug))
            ->assertViewHas('cartMenuIds', [$here->id]);
    }
}
