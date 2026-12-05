<?php

namespace Database\Seeders;

use App\Enums\DeliveryStatus;
use App\Enums\FulfilledBy;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Models\Activity;
use App\Models\Business;
use App\Models\Category;
use App\Models\Chat;
use App\Models\Events;
use App\Models\FoodCategory;
use App\Models\GalleryBusiness;
use App\Models\Message;
use App\Models\News;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use App\Models\QnA;
use App\Models\Testimonial;
use App\Models\Type;
use App\Models\User;
use App\Services\Checkout\OrderPricing;
use Carbon\CarbonInterface;
use Database\Seeders\Demo\PlaceholderImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A complete, fictional marketplace for demos and screenshots: five
 * Indonesian food businesses in Melbourne with menus and options, orders
 * in every state, reviews, chats, payouts, news, events and FAQs.
 *
 *   php artisan migrate:fresh --seed --seeder=DemoSeeder   (empty database only!)
 *   php artisan demo:reset                                 (demo sites, APP_DEMO=true)
 *
 * Every account uses the password in PASSWORD; see README for the list.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Demo12345';

    /** @var array<string, Product> product name => product */
    private array $products = [];

    public function run(): void
    {
        $this->call(RoleSeeder::class);
        Storage::disk('public')->deleteDirectory('demo');

        $admin = $this->user('admin@demo.test', 'Taste of Indonesia Support', 'superadmin');
        $customer = $this->user('customer@demo.test', 'Sari Wijaya', 'customer', ['address' => '18 Lygon St, Carlton VIC 3053', 'contact' => '0412 345 678']);
        $others = [
            $this->user('tom@demo.test', 'Tom Nguyen', 'customer'),
            $this->user('rina@demo.test', 'Rina Hartono', 'customer'),
            $this->user('james@demo.test', 'James O\'Brien', 'customer'),
        ];
        $courier = $this->user('courier@demo.test', 'Budi Santoso', 'partner', ['contact' => '0433 221 100']);

        $types = collect(['Restaurant', 'Shop'])->mapWithKeys(fn ($title) => [$title => Type::firstOrCreate(['title' => $title])]);
        $cuisines = collect(['Halal', 'Padang', 'Javanese', 'Balinese', 'Street food', 'Desserts', 'Groceries'])
            ->mapWithKeys(fn ($title) => [$title => FoodCategory::firstOrCreate(['title' => $title])]);

        $minang = $this->business('seller@demo.test', 'Dewi Kartika', $types['Restaurant'], [
            'name' => 'Rumah Makan Minang Jaya',
            'description' => 'Padang food the way it is served in West Sumatra: slow-cooked rendang, gulai and sambal hijau, made fresh every morning in the heart of Melbourne.',
            'address' => '210 Swanston St, Melbourne VIC 3000',
            'latitude' => -37.8113, 'longitude' => 144.9654,
            'flat_rate' => 5,
        ], ['Halal', 'Padang'], $cuisines, bank: true);

        $jawa = $this->business('mbok.sri@demo.test', 'Sri Lestari', $types['Restaurant'], [
            'name' => 'Dapur Jawa Mbok Sri',
            'description' => 'Home-style Central Javanese cooking from Mbok Sri\'s family recipes: gudeg, soto ayam and crispy tempe mendoan.',
            'address' => '85 Barkly St, Footscray VIC 3011',
            'latitude' => -37.8005, 'longitude' => 144.8990,
            'shipping_type' => 'flat_plus_per_km', 'flat_rate' => 3, 'per_km_rate' => 1, 'per_km_unit' => 1,
        ], ['Halal', 'Javanese'], $cuisines);

        $bali = $this->business('made@demo.test', 'Made Wirawan', $types['Restaurant'], [
            'name' => 'Bali Bowl Kitchen',
            'description' => 'Bright Balinese bowls by the beach: nasi campur, sate lilit and ayam betutu with house-made sambal matah.',
            'address' => '14 Acland St, St Kilda VIC 3182',
            'latitude' => -37.8676, 'longitude' => 144.9803,
            'shipping_type' => 'per_km', 'per_km_rate' => 1.5, 'per_km_unit' => 1,
        ], ['Balinese', 'Street food'], $cuisines);

        $toko = $this->business('toko@demo.test', 'Hendra Gunawan', $types['Shop'], [
            'name' => 'Toko Rempah Nusantara',
            'description' => 'Indonesian groceries in Box Hill: spices, sambal, kecap, tempeh, krupuk and snacks from across the archipelago.',
            'address' => '9 Station St, Box Hill VIC 3128',
            'latitude' => -37.8189, 'longitude' => 145.1218,
            'services' => ['Pickup', 'Delivery'],
            'flat_rate' => 9,
        ], ['Groceries'], $cuisines);

        $martabak = $this->business('martabak@demo.test', 'Agus Pratama', $types['Restaurant'], [
            'name' => 'Martabak Malam',
            'description' => 'A late-night cloud kitchen for sweet and savoury martabak. Order online and collect from Rumah Makan Minang Jaya.',
            'address' => null, 'latitude' => null, 'longitude' => null,
            'is_virtual' => true, 'supports_delivery' => false,
            'services' => ['Pickup'],
        ], ['Street food', 'Desserts'], $cuisines);
        $martabak->pickupLocations()->sync([$minang->id]);

        $this->menu($minang, [
            'Rice dishes' => [
                ['Nasi Rendang', 18.5, 'Beef rendang slow-cooked for eight hours in coconut and spices, with rice, sambal hijau and cassava leaves.'],
                ['Nasi Ayam Pop', 17, 'Tender Padang-style fried chicken with rice, sambal and greens.'],
                ['Nasi Gulai Ikan', 18, 'Fish in turmeric coconut curry with rice.'],
            ],
            'Sides' => [
                ['Gulai Nangka', 8, 'Young jackfruit curry.'],
                ['Perkedel Kentang (3)', 6, 'Potato fritters.'],
            ],
            'Drinks' => [
                ['Es Teh Manis', 4, 'Sweet iced jasmine tea.'],
                ['Es Cendol', 7, 'Pandan jelly, coconut milk and palm sugar.'],
            ],
        ], [
            ['Spice level', true, 1, [['Mild', 0], ['Medium', 0], ['Pedas banget', 0]], ['Nasi Rendang', 'Nasi Ayam Pop', 'Nasi Gulai Ikan']],
            ['Extras', false, 3, [['Extra rice', 2], ['Telur balado', 3], ['Extra sambal hijau', 1.5]], ['Nasi Rendang', 'Nasi Ayam Pop', 'Nasi Gulai Ikan']],
            ['Ice', false, 1, [['Less ice', 0], ['No ice', 0]], ['Es Teh Manis', 'Es Cendol']],
        ]);

        $this->menu($jawa, [
            'Mains' => [
                ['Gudeg Komplit', 19, 'Young jackfruit stewed in palm sugar and teak leaves, with chicken, egg, tofu and krecek.'],
                ['Soto Ayam Lamongan', 16, 'Turmeric chicken soup with glass noodles, koya and a squeeze of lime.'],
                ['Bakso Malang', 16.5, 'Beef meatball soup with fried and steamed dumplings.'],
            ],
            'Snacks' => [
                ['Tempe Mendoan (5)', 8, 'Thin tempeh fritters with sweet soy and chilli.'],
                ['Tahu Isi (4)', 8, 'Stuffed fried tofu.'],
            ],
        ], [
            ['Spice level', true, 1, [['Not spicy', 0], ['A little', 0], ['Spicy', 0]], ['Soto Ayam Lamongan', 'Bakso Malang']],
            ['Add-ons', false, 2, [['Extra egg', 2], ['Extra krecek', 2.5]], ['Gudeg Komplit']],
        ]);

        $this->menu($bali, [
            'Bowls' => [
                ['Nasi Campur Bali', 21, 'Rice with sate lilit, ayam suwir, lawar, peanuts and sambal matah.'],
                ['Ayam Betutu', 22, 'Chicken slow-cooked in base genep spices.'],
            ],
            'Satay' => [
                ['Sate Lilit (6)', 14, 'Minced fish satay on lemongrass sticks.'],
                ['Sate Ayam (8)', 15, 'Chicken satay with peanut sauce.'],
            ],
        ], [
            ['Sambal', false, 2, [['Sambal matah', 0], ['Sambal embe', 0], ['Extra sambal', 1]], ['Nasi Campur Bali', 'Ayam Betutu', 'Sate Lilit (6)', 'Sate Ayam (8)']],
        ]);

        $this->menu($toko, [
            'Pantry' => [
                ['Kecap Manis 600 ml', 6.5, 'Sweet soy sauce.'],
                ['Sambal Oelek 375 g', 5.5, 'Fresh chilli paste.'],
                ['Bumbu Rendang Paste', 4.5, 'Spice paste for 1 kg of beef.'],
            ],
            'Fresh & frozen' => [
                ['Tempeh 250 g', 4, 'Made locally every week.'],
                ['Krupuk Udang 500 g', 7.5, 'Prawn crackers, ready to fry.'],
            ],
        ], []);

        $this->menu($martabak, [
            'Martabak' => [
                ['Martabak Manis Coklat Keju', 18, 'Thick sweet pancake with chocolate sprinkles and cheese.'],
                ['Martabak Telur', 17, 'Crispy savoury pancake filled with egg, beef and spring onion.'],
            ],
        ], [
            ['Size', true, 1, [['Half', -6], ['Whole', 0]], ['Martabak Manis Coklat Keju', 'Martabak Telur']],
        ]);

        $this->orders($minang, $customer, $others, $courier);
        $this->order($jawa, $customer, [['Soto Ayam Lamongan', 2], ['Tempe Mendoan (5)', 1]], 'delivery', DeliveryStatus::Delivered, PaymentStatus::Paid, now()->subDays(9), FulfilledBy::Seller, review: [5, 'Kuahnya seger banget, just like in Surabaya. Arrived hot.']);
        $this->order($bali, $others[0], [['Nasi Campur Bali', 2]], 'pickup', DeliveryStatus::Delivered, PaymentStatus::Paid, now()->subDays(4), review: [4, 'Great sambal matah. Pickup was quick.']);
        $this->order($martabak, $others[1], [['Martabak Manis Coklat Keju', 1]], 'pickup', DeliveryStatus::Delivered, PaymentStatus::Paid, now()->subDays(2), review: [5, 'Martabak manisnya tebal dan legit!']);

        Payout::create([
            'business_id' => $minang->id, 'amount' => 120, 'status' => PayoutStatus::Paid, 'reference' => 'TOI-'.now()->subMonth()->format('M').'-001',
            'payout_date' => now()->subDays(14), 'description' => 'Orders delivered in the first half of the month',
        ]);

        $this->chats($minang, $customer, $admin);
        $this->content();

        Notification::create(['user_id' => $customer->id, 'title' => 'Order confirmed', 'message' => 'Your order from Rumah Makan Minang Jaya is confirmed and being prepared.', 'url' => route('orders.index'), 'is_read' => false]);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function user(string $email, string $name, string $role, array $extra = []): User
    {
        $user = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => self::PASSWORD, ...$extra]);
        $user->addRole($role);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $cuisineNames
     * @param  Collection<string, FoodCategory>  $cuisines
     */
    private function business(string $ownerEmail, string $ownerName, Type $type, array $attributes, array $cuisineNames, $cuisines, bool $bank = false): Business
    {
        $owner = $this->user($ownerEmail, $ownerName, 'customer', ['contact' => '04'.random_int(10, 99).' '.random_int(100, 999).' '.random_int(100, 999)]);
        $hours = collect(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'])
            ->mapWithKeys(fn ($day) => [$day => in_array($day, ['Friday', 'Saturday'], true) ? '11:00 - 23:00' : '11:00 - 21:30'])
            ->all();

        $business = Business::create([
            'type_id' => $type->id,
            'user_id' => $owner->id,
            'country' => 'Australia',
            'city' => str_contains((string) ($attributes['address'] ?? ''), 'Melbourne') || ! isset($attributes['address']) ? 'Melbourne' : Str::of($attributes['address'])->afterLast(', ')->before(' VIC')->toString(),
            'logo' => PlaceholderImage::logo($attributes['name']),
            'open_hours' => $hours,
            // Demo stores stay open so the checkout can be tried at any hour.
            'status_mode' => 'manual_open',
            'services' => ['Dine In', 'Pickup', 'Delivery'],
            'contact' => [['type' => 'wa', 'details' => '+61 400 000 000'], ['type' => 'email', 'details' => $ownerEmail]],
            'media_social' => [['platform' => 'instagram', 'link' => 'https://www.instagram.com/']],
            'is_verified' => true,
            'shipping_type' => 'flat',
            'flat_rate' => 0,
            'per_km_rate' => 0,
            'per_km_unit' => 1,
            'price_per_kg' => 0,
            'supports_pickup' => true,
            'supports_delivery' => true,
            'is_virtual' => false,
            ...$attributes,
        ]);

        $business->food_categories()->sync(collect($cuisineNames)->map(fn ($name) => $cuisines[$name]->id));
        GalleryBusiness::create([
            'business_id' => $business->id,
            'title' => $business->name,
            'image' => PlaceholderImage::initials('covers', $business->name, 1600, 900, plate: true),
        ]);

        if ($bank) {
            $business->forceFill(['payout_account_name' => $business->name, 'payout_bsb' => '063000', 'payout_account_number' => '12345678'])->save();
        }

        Activity::create(['business_id' => $business->id, 'type' => 'product', 'title' => 'Menu published', 'description' => 'Your menu is live and customers can order online.']);

        return $business->refresh();
    }

    /**
     * @param  array<string, list<array{0: string, 1: float, 2: string}>>  $sections  category => [name, price, description]
     * @param  list<array{0: string, 1: bool, 2: int, 3: list<array{0: string, 1: float}>, 4: list<string>}>  $groups  [name, required, max, options, products]
     */
    private function menu(Business $business, array $sections, array $groups): void
    {
        foreach ($sections as $categoryName => $items) {
            $category = Category::create(['business_id' => $business->id, 'name' => $categoryName]);

            foreach ($items as [$name, $price, $description]) {
                $product = Product::create([
                    'business_id' => $business->id,
                    'name' => $name,
                    'desc' => $description,
                    'price' => $price,
                    'stock' => 40,
                    'is_sell' => true,
                    'weight' => 0,
                    'image' => PlaceholderImage::initials('products', $name, 600, 600, plate: true),
                ]);
                $product->categories()->attach($category->id);
                $this->products[$name] = $product;
            }
        }

        foreach ($groups as [$name, $required, $max, $options, $productNames]) {
            $group = ProductOptionGroup::create(['business_id' => $business->id, 'name' => $name, 'is_required' => $required, 'max_selection' => $max]);

            foreach ($options as [$optionName, $price]) {
                $group->options()->create(['name' => $optionName, 'price' => $price]);
            }

            $group->products()->attach(collect($productNames)->map(fn ($productName) => $this->products[$productName]->id));
        }
    }

    /**
     * The main demo store gets orders in every state, spread over two months for the charts.
     *
     * @param  list<User>  $others
     */
    private function orders(Business $store, User $customer, array $others, User $courier): void
    {
        $reviews = [
            [5, 'Rendangnya juara! Tender, rich and properly spicy. Reminds me of home.'],
            [5, 'Best ayam pop in Melbourne. Generous portions and friendly staff.'],
            [4, 'Delicious gulai ikan. Delivery took a little longer than expected but the food was still hot.'],
            [5, 'Es cendol is the perfect end to a Padang feast.'],
        ];

        $buyers = [$customer, ...$others];
        foreach (range(1, 14) as $i) {
            $buyer = $buyers[$i % count($buyers)];
            $pickup = $i % 3 === 0;
            $this->order(
                $store, $buyer,
                [[['Nasi Rendang', 'Nasi Ayam Pop', 'Nasi Gulai Ikan'][$i % 3], 1 + $i % 2], [['Es Teh Manis', 'Es Cendol', 'Perkedel Kentang (3)'][$i % 3], 1]],
                $pickup ? 'pickup' : 'delivery',
                DeliveryStatus::Delivered, PaymentStatus::Paid,
                now()->subDays(58 - $i * 4)->setTime(12 + $i % 8, 15),
                $pickup ? null : ($i % 2 ? FulfilledBy::Seller : FulfilledBy::Courier),
                ! $pickup && $i % 2 === 0 ? $courier : null,
                review: $i <= count($reviews) * 2 && $i % 2 === 0 ? $reviews[$i / 2 - 1] : null,
            );
        }

        // Live orders, newest first in the dashboard.
        $this->order($store, $customer, [['Nasi Rendang', 2], ['Es Cendol', 2]], 'delivery', DeliveryStatus::Waiting, PaymentStatus::Pending, now()->subMinutes(25), note: 'Pedas banget please!');
        $this->order($store, $others[0], [['Nasi Ayam Pop', 1]], 'pickup', DeliveryStatus::Waiting, PaymentStatus::Pending, now()->subMinutes(70));
        $this->order($store, $customer, [['Nasi Gulai Ikan', 1], ['Gulai Nangka', 1]], 'delivery', DeliveryStatus::OnDelivery, PaymentStatus::Paid, now()->subHours(1), FulfilledBy::Seller);
        $this->order($store, $others[1], [['Nasi Rendang', 3]], 'delivery', DeliveryStatus::Assigned, PaymentStatus::Paid, now()->subHours(2), FulfilledBy::Courier, $courier);
        $this->order($store, $others[2], [['Nasi Ayam Pop', 2]], 'delivery', DeliveryStatus::Confirmed, PaymentStatus::Paid, now()->subHours(3), FulfilledBy::Courier);

        // A cancelled, fully refunded order and one the store declined.
        $refunded = $this->order($store, $others[1], [['Nasi Rendang', 1]], 'delivery', DeliveryStatus::Canceled, PaymentStatus::Paid, now()->subDays(6), FulfilledBy::Seller);
        $refunded->refunds()->create(['amount' => $refunded->gross_price, 'reason' => 'Order cancelled', 'provider_refund_id' => 're_demo_'.Str::random(12)]);
        $this->order($store, $others[2], [['Es Teh Manis', 4]], 'pickup', DeliveryStatus::Canceled, PaymentStatus::Failed, now()->subDays(11));
    }

    /**
     * @param  list<array{0: string, 1: int}>  $lines  [product name, quantity]
     * @param  array{0: int, 1: string}|null  $review
     */
    private function order(
        Business $store, User $buyer, array $lines, string $option, DeliveryStatus $status, PaymentStatus $paymentStatus,
        CarbonInterface $at, ?FulfilledBy $fulfilledBy = null, ?User $courier = null, ?array $review = null, ?string $note = null,
    ): Order {
        $subtotal = 0;
        $items = [];

        foreach ($lines as [$name, $quantity]) {
            $product = $this->products[$name];
            $group = $product->optionGroups()->with('options')->where('is_required', true)->first();
            $choice = $group?->options->first();
            $unit = (int) round(((float) $product->price + (float) ($choice->price ?? 0)) * 100);
            $subtotal += $unit * $quantity;

            $items[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $quantity,
                'unit_price' => $unit / 100,
                'total_price' => $unit * $quantity / 100,
                'weight_actual' => 0,
                'note' => $note,
                'options' => $choice ? [['group_id' => $group->id, 'group_name' => $group->name, 'selected' => [['id' => $choice->id, 'name' => $choice->name, 'price' => (float) $choice->price]]]] : [],
            ];
            $note = null;
        }

        $delivery = $option === 'delivery' ? (int) round(((float) $store->flat_rate ?: 6) * 100) : 0;
        $fee = (int) round((float) config('marketplace.order_fee') * 100);
        $total = $subtotal + $delivery + $fee;

        $payment = Payment::create(['payment_method' => 'card', 'status' => $paymentStatus, 'transaction_id' => 'pi_demo_'.Str::random(16)]);

        $order = new Order([
            'user_id' => $buyer->id,
            'payment_id' => $payment->id,
            'business_id' => $store->id,
            'pickup_business_id' => $store->is_virtual ? $store->pickupLocations->first()?->id : null,
            'order_number' => 'TOI-'.strtoupper(Str::random(8)),
            'subtotal' => $subtotal / 100,
            'tax' => 0,
            'delivery_fee' => $delivery / 100,
            'shipping_cost' => 0,
            'order_fee' => $fee / 100,
            'total_price' => $total / 100,
            'gross_price' => app(OrderPricing::class)->grossUp($total) / 100,
            'shipping_address' => $option === 'delivery' ? ($buyer->address ?: '45 Johnston St, Fitzroy VIC 3065') : ($store->address ?? 'Pickup'),
            'shipping_lat' => $option === 'delivery' ? -37.7985 : null,
            'shipping_lng' => $option === 'delivery' ? 144.9790 : null,
            'delivery_option' => $option,
            'fulfilled_by' => $fulfilledBy,
            'delivery_status' => $status,
            'order_date' => $at,
            'partner_id' => $courier?->id,
        ]);
        $order->created_at = $at;
        $order->updated_at = $at;
        $order->saveQuietly();
        $order->items()->createMany($items);

        if ($review) {
            Testimonial::create([
                'order_id' => $order->id,
                'business_id' => $store->id,
                'user_id' => $buyer->id,
                'name' => $buyer->name,
                'rating' => $review[0],
                'description' => $review[1],
                'publishedAtDate' => $at->copy()->addDay(),
            ])->forceFill($review[0] === 5 ? ['reply' => 'Terima kasih banyak! See you again soon.', 'replied_at' => $at->copy()->addDays(2), 'replied_by' => $store->user_id] : [])->save();
        }

        return $order;
    }

    private function chats(Business $store, User $customer, User $support): void
    {
        $chat = Chat::create(['business_id' => $store->id, 'user_one_id' => $customer->id, 'user_two_id' => $store->user_id]);
        $messages = [
            [$customer->id, 'Halo! Is the rendang very spicy? Ordering for my parents too.', 50],
            [$store->user_id, 'Halo Kak! It\'s medium. Choose "Mild" when you order and we\'ll keep the chilli on the side.', 45],
            [$customer->id, 'Perfect, terima kasih 🙏', 40],
        ];
        foreach ($messages as [$sender, $text, $minutesAgo]) {
            Message::create(['chat_id' => $chat->id, 'sender_id' => $sender, 'message' => $text, 'type' => 'text', 'is_read' => $sender === $customer->id])
                ->forceFill(['created_at' => now()->subMinutes($minutesAgo)])->save();
        }

        $help = Chat::create(['business_id' => null, 'user_one_id' => $customer->id, 'user_two_id' => $support->id]);
        Message::create(['chat_id' => $help->id, 'sender_id' => $support->id, 'message' => 'Welcome to Taste of Indonesia! Message us here if you need help with an order.', 'type' => 'text', 'is_read' => true]);
    }

    private function content(): void
    {
        $articles = [
            ['A beginner\'s guide to Padang food in Melbourne', 'Rendang, gulai, ayam pop: what to order the first time you walk into a nasi Padang restaurant, and how the "hidang" style of serving works.'],
            ['Five Indonesian pantry staples worth keeping at home', 'Kecap manis, sambal oelek, terasi, candlenuts and palm sugar: what each one does and where to find them in Melbourne.'],
            ['Meet the cooks behind Melbourne\'s Javanese kitchens', 'From gudeg to soto, three family kitchens on keeping their grandmothers\' recipes alive in Australia.'],
        ];
        foreach ($articles as $i => [$title, $summary]) {
            News::create([
                'title' => $title,
                'image_news' => PlaceholderImage::make('news', $title, 'Taste of Indonesia', 1200, 630),
                'writer' => 'Taste of Indonesia team',
                'time_read' => 3 + $i,
                'date_published' => now()->subDays(5 + $i * 9),
                'desc' => "<p>{$summary}</p><h2>Where to start</h2><p>Ask the staff what came out of the kitchen this morning, and don't skip the sambal.</p><ul><li>Order a mix of dishes to share.</li><li>Eat with rice and your right hand if you like.</li></ul>",
                'meta_keywords' => 'Indonesian food, Melbourne',
                'status' => 'published',
            ]);
        }

        $events = [
            ['Indonesian Street Food Night', 'Night market', 'Queen Victoria Market', '513 Elizabeth St, Melbourne VIC 3000', 12],
            ['Rendang Cooking Class', 'Workshop', 'Rumah Makan Minang Jaya', '210 Swanston St, Melbourne VIC 3000', 26],
            ['Festival Nusantara 2026', 'Food Festival', 'Federation Square', 'Swanston St & Flinders St, Melbourne VIC 3000', -20],
        ];
        foreach ($events as [$title, $kind, $place, $street, $inDays]) {
            $start = now()->addDays($inDays)->setTime(17, 0);
            Events::create([
                'title' => $title,
                'place_name' => $place,
                'street_name' => $street,
                'type_events' => $kind,
                'date_events' => $start->format('l j F').' from 5PM to 10PM',
                'start_time' => $start,
                'end_time' => $start->copy()->setTime(22, 0),
                'image_events' => PlaceholderImage::make('events', $title, $start->format('j F Y').' · '.$place, 1200, 630),
                'desc' => "<p>{$title} at {$place}: Indonesian food, music and culture. Free entry, food from local Indonesian businesses.</p>",
                'contact_organizer' => [['type' => 'website', 'value' => 'https://example.com']],
            ]);
        }

        foreach ([
            ['How does ordering work?', 'Add dishes to your cart, check out, and your card is authorised. You\'re only charged when the store accepts your order.'],
            ['Can I pick up my order?', 'Yes. Choose Pickup at checkout and collect it from the store during its opening hours.'],
            ['How do I list my business?', 'Create an account, then choose "List your business". Once our team approves it you can add your menu and start taking orders.'],
            ['What if something is wrong with my order?', 'Message the store or our support team from your order page within 48 hours. See our refund policy for details.'],
        ] as [$question, $answer]) {
            QnA::create(['question' => $question, 'answer' => $answer]);
        }
    }
}
