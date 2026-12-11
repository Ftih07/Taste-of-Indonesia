<?php

namespace Tests\Feature\Security;

use App\Models\Business;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CartPricingTest extends TestCase
{
    private User $customer;

    private Business $business;

    private Product $product;

    private ProductOptionGroup $group;

    private ProductOption $extraEgg;

    private ProductOption $extraRice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = $this->customer();
        $this->business = Business::factory()->create();
        $this->product = Product::factory()->for($this->business)->create(['price' => 12.50, 'stock' => 10]);

        $this->group = ProductOptionGroup::factory()->for($this->business)->create(['name' => 'Extras', 'max_selection' => 1]);
        $this->extraEgg = ProductOption::factory()->for($this->group, 'group')->create(['name' => 'Egg', 'price' => 2.00]);
        $this->extraRice = ProductOption::factory()->for($this->group, 'group')->create(['name' => 'Rice', 'price' => 3.00]);
        $this->product->optionGroups()->attach($this->group);
    }

    /**
     * @param  list<array{id: int, price?: float}>  $selected
     */
    private function addToCart(array $selected = [], array $overrides = []): TestResponse
    {
        return $this->actingAs($this->customer)->postJson('/cart/add', array_merge([
            'product_id' => $this->product->id,
            'business_id' => $this->business->id,
            'quantity' => 2,
            'unit_price' => 0.01,
            'options' => json_encode($selected ? [['group_name' => 'whatever', 'selected' => $selected]] : []),
        ], $overrides));
    }

    public function test_client_supplied_unit_price_is_ignored(): void
    {
        $this->addToCart()->assertOk();

        $item = CartItem::sole();
        $this->assertEquals(12.50, $item->unit_price);
        $this->assertEquals(25.00, $item->total_price);
    }

    public function test_option_prices_come_from_the_database(): void
    {
        $this->addToCart([['id' => $this->extraEgg->id, 'price' => 0]])->assertOk();

        $item = CartItem::sole();
        $this->assertEquals(29.00, $item->total_price); // (12.50 + 2.00) x 2
        $this->assertSame('Extras', $item->options[0]['group_name']);
        $this->assertEquals(2.00, $item->options[0]['selected'][0]['price']);
    }

    public function test_options_from_another_product_are_rejected(): void
    {
        $foreign = ProductOption::factory()->create(['price' => -50]);

        $this->addToCart([['id' => $foreign->id]])->assertUnprocessable();
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_max_selection_is_enforced(): void
    {
        $this->addToCart([['id' => $this->extraEgg->id], ['id' => $this->extraRice->id]])->assertUnprocessable();
    }

    public function test_required_groups_must_have_a_selection(): void
    {
        $this->group->update(['is_required' => true]);

        $this->addToCart()->assertUnprocessable();
    }

    public function test_product_must_belong_to_the_given_business(): void
    {
        $this->addToCart([], ['business_id' => Business::factory()->create()->id])->assertUnprocessable();
    }

    public function test_adding_the_same_line_twice_merges_quantities(): void
    {
        $this->addToCart([['id' => $this->extraEgg->id]]);
        $this->addToCart([['id' => $this->extraEgg->id]]);

        $item = CartItem::sole();
        $this->assertSame(4, $item->quantity);
        $this->assertEquals(58.00, $item->total_price);
    }

    public function test_updating_a_line_reprices_it(): void
    {
        $this->addToCart();
        $item = CartItem::sole();

        $this->postJson("/cart/update/{$item->id}", [
            'quantity' => 3,
            'options' => json_encode([['selected' => [['id' => $this->extraRice->id, 'price' => 0]]]]),
        ])->assertOk();

        $this->assertEquals(46.50, $item->fresh()->total_price); // (12.50 + 3.00) x 3
    }

    public function test_editing_a_line_changes_its_options_and_note_and_can_clear_the_note(): void
    {
        $this->addToCart([['id' => $this->extraEgg->id]], ['note' => 'Less spicy']);
        $item = CartItem::sole();

        // What the cart drawer's Edit dialog loads.
        $this->getJson("/cart/item/{$item->id}")
            ->assertOk()
            ->assertJsonPath('cart_item.note', 'Less spicy')
            ->assertJsonPath('cart_item.options.0.selected.0.id', $this->extraEgg->id)
            ->assertJsonPath('all_option_groups.0.options.1.name', 'Rice');
        $this->getJson('/cart')->assertJsonPath('cart.0.note', 'Less spicy');

        $this->postJson("/cart/update/{$item->id}", [
            'quantity' => 2,
            'note' => 'No peanuts',
            'options' => json_encode([['group_id' => $this->group->id, 'selected' => [['id' => $this->extraRice->id]]]]),
        ])->assertOk();

        $item->refresh();
        $this->assertSame('No peanuts', $item->note);
        $this->assertSame([$this->extraRice->id], array_column($item->options[0]['selected'], 'id'));
        $this->assertEquals(31.00, $item->total_price); // (12.50 + 3.00) x 2

        $this->postJson("/cart/update/{$item->id}", ['note' => ''])->assertOk();
        $this->assertNull($item->fresh()->note);
    }

    public function test_checkout_reprices_a_tampered_cart_from_the_database(): void
    {
        $cart = Cart::factory()->create(['user_id' => $this->customer->id, 'business_id' => $this->business->id]);
        $item = CartItem::factory()->for($cart)->for($this->product)->create([
            'quantity' => 2,
            'unit_price' => 0.01,
            'total_price' => 0.02,
        ]);

        $this->actingAs($this->customer)->get(route('checkout.show', $this->business->id))->assertOk();

        $this->assertEquals(25.00, $item->fresh()->total_price);
    }

    public function test_legacy_double_encoded_options_are_still_readable(): void
    {
        $cart = Cart::factory()->create(['user_id' => $this->customer->id, 'business_id' => $this->business->id]);
        $legacy = json_encode(json_encode([['group_name' => 'Extras', 'selected' => [['id' => $this->extraEgg->id, 'price' => 2]]]]));
        $id = DB::table('cart_items')->insertGetId([
            'cart_id' => $cart->id, 'product_id' => $this->product->id, 'quantity' => 1,
            'unit_price' => 12.5, 'total_price' => 14.5, 'options' => $legacy,
        ]);

        $this->assertSame($this->extraEgg->id, CartItem::find($id)->options[0]['selected'][0]['id']);
    }
}
