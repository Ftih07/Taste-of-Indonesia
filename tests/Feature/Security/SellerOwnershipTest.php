<?php

namespace Tests\Feature\Security;

use App\Enums\DeliveryStatus;
use App\Enums\PaymentStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use App\Models\Testimonial;
use App\Models\User;
use Tests\TestCase;

class SellerOwnershipTest extends TestCase
{
    private User $seller;

    private Business $own;

    private Business $other;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->seller, $this->own] = $this->seller();
        [, $this->other] = $this->seller();

        $this->actingAs($this->seller);
    }

    public function test_cannot_approve_or_reject_another_businesses_order(): void
    {
        $order = Order::factory()->for($this->other)->create();

        $this->patch(route('dashboard.orders.approve', $order))->assertForbidden();
        $this->patch(route('dashboard.orders.reject', $order))->assertForbidden();
        $this->patch(route('dashboard.orders.updateStatus', $order), ['delivery_status' => 'delivered'])->assertForbidden();

        $this->assertSame(DeliveryStatus::Waiting, $order->fresh()->delivery_status);
        $this->assertSame(PaymentStatus::Pending, $order->payment->fresh()->status);
    }

    public function test_can_update_status_of_own_order(): void
    {
        $order = Order::factory()->for($this->own)->create(['delivery_status' => 'confirmed', 'fulfilled_by' => 'seller']);
        $order->payment->update(['status' => 'paid']);

        $this->from(route('dashboard.orders.show', $order->id))
            ->patch(route('dashboard.orders.updateStatus', $order), ['delivery_status' => 'on_delivery'])
            ->assertRedirect(route('dashboard.orders.show', $order->id));

        $this->assertSame(DeliveryStatus::OnDelivery, $order->fresh()->delivery_status);
    }

    public function test_cannot_delete_another_businesses_option_group_or_category(): void
    {
        $group = ProductOptionGroup::factory()->for($this->other)->create();
        $category = Category::factory()->for($this->other)->create();

        $this->delete(route('dashboard.product.optionGroup.destroy', $group->id))->assertForbidden();
        $this->delete(route('dashboard.product.category.destroy', $category->id))->assertForbidden();

        $this->assertModelExists($group);
        $this->assertModelExists($category);
    }

    public function test_can_delete_own_option_group_and_category(): void
    {
        $group = ProductOptionGroup::factory()->for($this->own)->create();
        $category = Category::factory()->for($this->own)->create();

        $this->delete(route('dashboard.product.optionGroup.destroy', $group->id))->assertRedirect();
        $this->delete(route('dashboard.product.category.destroy', $category->id))->assertRedirect();

        $this->assertModelMissing($group);
        $this->assertModelMissing($category);
    }

    public function test_cannot_edit_or_delete_another_businesses_product(): void
    {
        $product = Product::factory()->for($this->other)->create();

        $this->get(route('dashboard.product.edit', $product->id))->assertForbidden();
        $this->delete(route('dashboard.product.destroy', $product->id))->assertForbidden();
        $this->assertModelExists($product);
    }

    public function test_cannot_attach_another_businesses_option_groups_or_categories(): void
    {
        $foreignGroup = ProductOptionGroup::factory()->for($this->other)->create();
        $foreignCategory = Category::factory()->for($this->other)->create();

        $this->post(route('dashboard.product.store'), [
            'name' => 'Rendang',
            'price' => 15,
            'stock' => 5,
            'option_groups' => [$foreignGroup->id],
            'categories' => [$foreignCategory->id],
        ])->assertSessionHasErrors(['option_groups.0', 'categories.0']);

        $this->assertDatabaseMissing('products', ['name' => 'Rendang']);
    }

    public function test_cannot_reply_to_a_testimonial_of_another_business(): void
    {
        $testimonial = Testimonial::factory()->for($this->other)->create();

        $this->post(route('dashboard.testimonial.reply', $testimonial), ['reply' => 'Thanks!'])->assertForbidden();
        $this->assertNull($testimonial->fresh()->reply);
    }

    public function test_can_reply_to_own_testimonial(): void
    {
        $testimonial = Testimonial::factory()->for($this->own)->create();

        $this->post(route('dashboard.testimonial.reply', $testimonial), ['reply' => 'Thanks!'])->assertRedirect();
        $this->assertSame('Thanks!', $testimonial->fresh()->reply);
    }

    public function test_product_prices_cannot_be_negative(): void
    {
        $this->post(route('dashboard.product.store'), ['name' => 'Gratis', 'price' => -5, 'stock' => 1])
            ->assertSessionHasErrors('price');
    }
}
