<?php

namespace Tests\Feature\Data;

use App\Filament\Resources\BusinessResource\Pages\ListBusinesses;
use App\Filament\Resources\TypeResource\Pages\ListTypes;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\Business;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payout;
use App\Models\Product;
use App\Models\QrLink;
use App\Models\Type;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\ForceDeleteAction;
use Illuminate\Database\QueryException;
use Livewire\Livewire;
use Tests\TestCase;

class DeletionSafetyTest extends TestCase
{
    public function test_deleting_a_product_keeps_order_history_and_clears_carts(): void
    {
        [$seller, $business] = $this->seller();
        $product = Product::factory()->for($business)->create(['name' => 'Rendang']);
        $item = OrderItem::factory()->for(Order::factory()->for($business))->for($product)->create(['product_name' => 'Rendang']);
        $cart = Cart::factory()->create(['business_id' => $business->id]);
        $cartItem = CartItem::factory()->for($cart)->for($product)->create();

        $this->actingAs($seller)->delete(route('dashboard.product.destroy', $product->id))->assertRedirect();

        $this->assertSoftDeleted($product);
        $this->assertModelExists($item);
        $this->assertSame('Rendang', $item->fresh()->product->name);
        $this->assertModelMissing($cartItem);
    }

    public function test_deleting_a_business_is_a_soft_delete_and_orders_survive(): void
    {
        [$seller, $business] = $this->seller();
        $order = Order::factory()->for($business)->create();
        Payout::create(['business_id' => $business->id, 'amount' => 50, 'status' => 'pending']);

        $this->actingAs($seller)->delete(route('dashboard.destroy'))->assertRedirect(route('home'));

        $this->assertSoftDeleted($business);
        $this->assertSame($business->id, $order->fresh()->business->id);
        $this->assertSame(1, Payout::count());
        $this->assertFalse($seller->fresh()->hasRole('seller'));

        $business->restore();
        $this->assertTrue($seller->fresh()->hasRole('seller'));
    }

    public function test_database_refuses_to_hard_delete_financial_parents(): void
    {
        $order = Order::factory()->create();
        OrderItem::factory()->for($order)->create();

        $this->expectException(QueryException::class);
        $order->business->forceDelete();
    }

    public function test_deleting_a_qr_link_only_detaches_it(): void
    {
        $qr = QrLink::create(['name' => 'Sticker', 'url' => 'https://example.com']);
        $business = Business::factory()->create(['qr_link_id' => $qr->id]);

        $qr->delete();

        $this->assertNull($business->fresh()->qr_link_id);
    }

    public function test_admin_cannot_delete_a_type_that_is_in_use(): void
    {
        $type = Business::factory()->create()->type;
        $unused = Type::factory()->create();

        $this->actingAs($this->admin());

        Livewire::test(ListTypes::class)
            ->callTableAction(DeleteAction::class, $type)
            ->assertNotified('Cannot delete');
        $this->assertModelExists($type);

        Livewire::test(ListTypes::class)->callTableAction(DeleteAction::class, $unused);
        $this->assertModelMissing($unused);
    }

    public function test_admin_cannot_permanently_delete_a_business_with_orders(): void
    {
        $business = Order::factory()->create()->business;
        $business->delete();

        $this->actingAs($this->admin());

        Livewire::test(ListBusinesses::class)
            ->filterTable('trashed', false) // only trashed
            ->callTableAction(ForceDeleteAction::class, $business)
            ->assertNotified('Cannot delete');

        $this->assertSoftDeleted($business);
    }

    public function test_admin_cannot_delete_a_customer_with_orders(): void
    {
        $customer = Order::factory()->create()->user;

        $this->actingAs($this->admin());

        Livewire::test(ListUsers::class)
            ->callTableAction(DeleteAction::class, $customer)
            ->assertNotified('Cannot delete');

        $this->assertModelExists($customer);
    }
}
