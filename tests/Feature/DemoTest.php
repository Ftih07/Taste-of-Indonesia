<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Models\Business;
use App\Models\Order;
use App\Models\Product;
use App\Models\TrafficLog;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoTest extends TestCase
{
    public function test_demo_seeder_builds_a_working_marketplace(): void
    {
        Storage::fake('public');

        $this->seed(DemoSeeder::class);

        $this->assertSame(11, Business::count());
        $this->assertTrue(Business::where('is_verified', true)->get()->every->takingOnlineOrders());
        $this->assertSame(1, Business::where('is_verified', false)->count());
        $seller = User::where('email', 'seller@demo.test')->sole();
        $this->assertTrue($seller->hasRole('seller'));
        $this->assertTrue(User::where('email', 'admin@demo.test')->sole()->isAdmin());
        $this->assertGreaterThan(150, Order::count());
        $this->assertGreaterThan(0, Order::where('delivery_status', DeliveryStatus::Canceled)->whereHas('refunds')->count());
        $this->assertGreaterThan(0, Order::where('delivery_status', DeliveryStatus::Waiting)->count());
        $this->assertGreaterThan(1000, TrafficLog::count());
        Storage::disk('public')->assertExists(Business::first()->logo);
        Storage::disk('public')->assertExists(Product::where('name', 'Nasi Rendang')->value('image'));

        // Every photo the seeder uses is credited.
        $credits = json_decode((string) file_get_contents(database_path('seeders/Demo/images/credits.json')), true);
        foreach (Product::pluck('image') as $image) {
            $this->assertArrayHasKey(str_replace('demo/', '', $image), $credits);
        }

        $this->actingAs($seller)->get(route('dashboard'))->assertOk()->assertSee('new orders to accept');
        $this->actingAs(User::where('email', 'customer@demo.test')->sole())->get(route('orders.index'))->assertOk();
        $this->get(route('business.show', 'rumah-makan-minang-jaya'))->assertOk()->assertSee('Nasi Rendang');
    }

    public function test_reset_refuses_outside_demo_sites_and_on_real_data(): void
    {
        config(['app.demo' => false]);
        $this->artisan('demo:reset')->assertFailed();

        config(['app.demo' => true]);
        $this->customer(); // real data, no admin@demo.test
        $this->artisan('demo:reset')->expectsOutputToContain('Refusing to wipe it')->assertFailed();
        $this->assertSame(1, User::count());

        // Someone registered the demo admin's email on a real site: still not demo data.
        User::factory()->create(['email' => 'admin@demo.test']);
        $this->artisan('demo:reset')->expectsOutputToContain('Refusing to wipe it')->assertFailed();
        $this->assertSame(2, User::count());
    }

    public function test_image_credits_only_on_demo_sites(): void
    {
        $this->get(route('demo.image-credits'))->assertNotFound();
        $this->get(route('home'))->assertDontSee('Image credits');

        config(['app.demo' => true]);
        $credits = json_decode((string) file_get_contents(database_path('seeders/Demo/images/credits.json')), true);
        $page = $this->get(route('demo.image-credits'))->assertOk();
        foreach ($credits as $photo) {
            $page->assertSee($photo['landing'], false);
        }
        $this->get(route('home'))->assertSee('Image credits');
    }

    public function test_demo_banner_and_accounts_only_on_demo_sites(): void
    {
        $this->get(route('login'))->assertDontSee('Demo accounts');

        config(['app.demo' => true]);
        $this->get(route('login'))->assertSee('Demo accounts')->assertSee('seller@demo.test')->assertSee('4242 4242 4242 4242');
    }
}
