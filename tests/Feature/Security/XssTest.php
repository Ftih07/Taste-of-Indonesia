<?php

namespace Tests\Feature\Security;

use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Models\Business;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Livewire\Livewire;
use Tests\TestCase;

class XssTest extends TestCase
{
    private const PAYLOAD = '<img src=x onerror=alert(1)>';

    public function test_menu_page_escapes_seller_written_product_descriptions(): void
    {
        $business = Business::factory()->create();
        Product::factory()->for($business)->create(['desc' => '">'.self::PAYLOAD]);

        $this->get(route('business.menu', $business->slug))
            ->assertOk()
            ->assertDontSee(self::PAYLOAD, escape: false)
            ->assertSee('&quot;&gt;&lt;img src=x onerror=alert(1)&gt;', escape: false);
    }

    public function test_admin_order_table_escapes_product_names(): void
    {
        $product = Product::factory()->create(['name' => self::PAYLOAD]);
        OrderItem::factory()->for(Order::factory())->for($product)->create();

        $this->actingAs($this->admin());

        Livewire::test(ListOrders::class)
            ->call('loadTable')
            ->assertDontSeeHtml(self::PAYLOAD)
            ->assertSeeHtml('<strong>&lt;img src');
    }
}
