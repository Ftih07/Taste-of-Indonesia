<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use App\Models\Testimonial;
use App\Models\User;
use Tests\TestCase;

class SellerDashboardTest extends TestCase
{
    private User $seller;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->seller, $this->business] = $this->seller();
        $this->actingAs($this->seller);
    }

    public function test_overview_lists_new_orders_and_compares_with_last_month_only_when_it_can(): void
    {
        $new = Order::factory()->for($this->business)->create(['delivery_status' => 'waiting']);

        $response = $this->get(route('dashboard'))->assertOk()->assertSee('1 new order to accept')->assertSee('#'.$new->order_number);

        $this->assertNull($response->viewData('stats')['revenue'][1]);
        $this->assertCount(12, $response->viewData('chart'));
        $this->get(route('dashboard', ['year' => 1999]))->assertOk()->assertViewHas('year', now()->year);
    }

    public function test_the_shell_has_working_sign_out_and_store_links(): void
    {
        $this->get(route('dashboard'))
            ->assertSee(route('logout'), false)
            ->assertSee(route('business.show', $this->business->slug), false)
            ->assertDontSee('action="#"', false);
    }

    public function test_menu_page_filters_products_and_counts_option_group_usage(): void
    {
        $group = ProductOptionGroup::factory()->for($this->business)->create(['name' => 'Spice level']);
        $rendang = Product::factory()->for($this->business)->create(['name' => 'Rendang', 'is_sell' => true, 'stock' => 3]);
        Product::factory()->for($this->business)->create(['name' => 'Soto', 'is_sell' => true, 'stock' => 0]);
        $rendang->optionGroups()->attach($group->id);

        $this->get(route('dashboard.product'))->assertOk()->assertSee('Rendang')->assertSee('used by 1 product');
        $this->get(route('dashboard.product', ['availability' => 'sold_out']))->assertSee('Soto')->assertDontSee('Rendang');
        $this->get(route('dashboard.product', ['option_group' => $group->id]))->assertSee('Rendang')->assertDontSee('Soto');
        $this->get(route('dashboard.product.create'))->assertOk()->assertSee('Spice level');
    }

    public function test_option_groups_need_at_least_one_valid_choice(): void
    {
        $this->post(route('dashboard.product.optionGroup.store'), ['name' => 'Size'])->assertSessionHasErrors('options');
        $this->post(route('dashboard.product.optionGroup.store'), ['name' => 'Size', 'max_selection' => 99, 'options' => [['name' => 'Large', 'price' => -1]]])
            ->assertSessionHasErrors(['max_selection', 'options.0.price']);
        $this->assertSame(0, ProductOptionGroup::count());

        $this->post(route('dashboard.product.optionGroup.store'), ['name' => 'Size', 'options' => [['name' => 'Large', 'price' => 2]]])
            ->assertRedirect(route('dashboard.product').'#option-groups');

        $group = ProductOptionGroup::sole();
        $large = $group->options()->sole();

        $this->put(route('dashboard.product.optionGroup.update', $group->id), [
            'name' => 'Size', 'is_required' => '1',
            'options' => [['id' => $large->id, 'name' => 'Large', 'price' => 3], ['name' => 'Small', 'price' => 0]],
        ])->assertSessionHasNoErrors();

        $this->assertTrue((bool) $group->fresh()->is_required);
        $this->assertSame(0, (int) $group->fresh()->max_selection); // empty means no limit
        $this->assertEqualsCanonicalizing(['Large', 'Small'], $group->options()->pluck('name')->all());
    }

    public function test_categories_redirect_back_to_their_tab(): void
    {
        $this->post(route('dashboard.product.category.store'), ['name' => '  Mains '])->assertRedirect(route('dashboard.product').'#categories');
        $this->assertSame('Mains', Category::sole()->name);
    }

    public function test_orders_page_has_status_counts_search_and_a_fixed_page_size(): void
    {
        $customer = User::factory()->create(['name' => 'Sari Dewi']);
        Order::factory()->for($this->business)->for($customer)->create(['delivery_status' => 'waiting']);
        Order::factory()->for($this->business)->count(2)->create(['delivery_status' => 'delivered']);

        $response = $this->get(route('dashboard.orders', ['per_page' => 100000]))->assertOk();
        $this->assertSame(1, $response->viewData('counts')['waiting']);
        $this->assertSame(15, $response->viewData('orders')->perPage());

        $this->get(route('dashboard.orders', ['q' => 'Sari']))->assertSee('Sari Dewi');
        $this->get(route('dashboard.orders', ['status' => 'delivered']))->assertDontSee('Sari Dewi');
        $this->get(route('dashboard.orders', ['status' => 'nonsense']))->assertSessionHasErrors('status');
    }

    public function test_order_page_shows_the_payout_and_how_to_accept(): void
    {
        $order = Order::factory()->for($this->business)->create(['delivery_status' => 'waiting', 'total_price' => 26, 'order_fee' => 1]);
        OrderItem::factory()->for($order)->create(['note' => 'No peanuts please', 'preference_if_unavailable' => 'merchant_recommendation']);

        $this->get(route('dashboard.orders.show', $order->id))
            ->assertOk()
            ->assertSee("Accept, I'll deliver it", false)
            ->assertDontSee('request a courier')
            ->assertSee('No peanuts please')
            ->assertSee('Let the store suggest a replacement')
            ->assertDontSee('merchant_recommendation')
            ->assertSee('A$25.00');
    }

    public function test_approve_errors_are_shown_on_the_order_page(): void
    {
        $order = Order::factory()->for($this->business)->create(['delivery_status' => 'confirmed']);

        $this->from(route('dashboard.orders.show', $order->id))
            ->followingRedirects()
            ->patch(route('dashboard.orders.approve', $order))
            ->assertSee('This order cannot be approved in its current state.');
    }

    public function test_profile_saves_opening_hours_closed_days_and_photo_captions(): void
    {
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        $this->put(route('dashboard.business.update'), [
            'type_id' => $this->business->type_id,
            'name' => 'Warung Baru',
            'status_mode' => 'auto',
            'address' => '1 Swanston St, Melbourne',
            'location' => 'https://maps.google.com/?q=-37.81,144.96',
            'open_hours_keys' => $days,
            'open_hours_values' => ['09:00 - 17:00', '09:00 - 17:00', '09:00 - 17:00', '09:00 - 17:00', '09:00 - 22:00', '10:00 - 22:00', 'Closed'],
        ])->assertRedirect(route('dashboard.business'))->assertSessionHasNoErrors();

        $business = $this->business->fresh();
        $this->assertSame('Warung Baru', $business->name);
        $this->assertSame('Closed', $business->open_hours['Sunday']);
        $this->assertSame('10:00 - 22:00', $business->open_hours['Saturday']);

        $hours = $this->get(route('dashboard.business'))->assertOk()->viewData('hours');
        $this->assertFalse($hours[6]['open']);
        $this->assertSame(['09:00', '22:00'], [$hours[4]['from'], $hours[4]['to']]);
    }

    public function test_sellers_can_reply_to_imported_google_reviews_without_an_account_to_notify(): void
    {
        $google = Testimonial::factory()->for($this->business)->create(['user_id' => null, 'publishedAtDate' => now()->subYear()]);
        $customer = Testimonial::factory()->for($this->business)->create();

        $this->get(route('dashboard.testimonial', ['filter' => 'unanswered']))->assertOk()->assertSee('Google review')->assertSee('Community review');

        $this->post(route('dashboard.testimonial.reply', $google), ['reply' => 'Terima kasih!'])->assertSessionHasNoErrors();
        $this->post(route('dashboard.testimonial.reply', $customer), ['reply' => 'Thanks for visiting'])->assertSessionHasNoErrors();

        $this->assertSame('Terima kasih!', $google->fresh()->reply);
        $this->assertSame($customer->user_id, Notification::sole()->user_id);
    }

    public function test_seller_chat_opens_inside_the_dashboard(): void
    {
        $this->get(route('chat.seller'))->assertOk()->assertSee('Seller dashboard')->assertSee('Talk to your customers');
    }
}
