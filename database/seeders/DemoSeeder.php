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
use App\Models\Voucher;
use App\Services\Checkout\OrderPricing;
use Carbon\CarbonInterface;
use Database\Seeders\Demo\PlaceholderImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A complete, fictional marketplace for demos and screenshots: ten
 * Indonesian food businesses in Melbourne and Sydney with menus and
 * options, three months of orders, reviews, chats, payouts, news, events,
 * FAQs and page views for the admin charts.
 *
 *   php artisan migrate:fresh --seed --seeder=DemoSeeder   (empty database only!)
 *   php artisan demo:reset                                 (demo sites, APP_DEMO=true)
 *
 * Every account uses the password in PASSWORD; see README for the list.
 * Photos are Creative Commons images from Openverse (Flickr), listed with
 * their authors and licences in Demo/images/credits.json and on /image-credits.
 * The businesses, people and reviews are made up.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Demo12345';

    /** @var array<string, Product> product name => product */
    private array $products = [];

    /** @var list<User> */
    private array $customers = [];

    public function run(): void
    {
        // Same data on every run: screenshots and docs stay accurate.
        mt_srand(2026);

        $this->call(RoleSeeder::class);
        Storage::disk('public')->deleteDirectory('demo');

        $admin = $this->user('admin@demo.test', 'Taste of Indonesia Support', 'superadmin');
        $customer = $this->user('customer@demo.test', 'Sari Wijaya', 'customer', ['address' => '18 Lygon St, Carlton VIC 3053', 'contact' => '0412 345 678'], monthsAgo: 5);
        $this->customers = [$customer];
        foreach ([
            ['tom', 'Tom Nguyen'], ['rina', 'Rina Hartono'], ['james', 'James O\'Brien'], ['putri', 'Putri Ayu'], ['michael', 'Michael Chen'],
            ['dimas', 'Dimas Saputra'], ['olivia', 'Olivia Smith'], ['andi', 'Andi Wijaya'], ['emma', 'Emma Wilson'], ['fajar', 'Fajar Nugroho'],
            ['grace', 'Grace Lim'], ['hannah', 'Hannah Taylor'], ['reza', 'Reza Mahendra'], ['lucy', 'Lucy Brown'], ['yusuf', 'Yusuf Hakim'],
        ] as [$handle, $name]) {
            $this->customers[] = $this->user("{$handle}@demo.test", $name, 'customer', monthsAgo: mt_rand(4, 9));
        }
        // Delivery partners: Indonesian export companies that deliver for the stores they work with.
        $courier = $this->user('courier@demo.test', 'Nusantara Ekspor', 'partner', ['contact' => '0433 221 100']);
        $jawaPartner = $this->user('partner2@demo.test', 'Jawa Dwipa Trading', 'partner', ['contact' => '0433 552 210']);
        $sulawesiPartner = $this->user('partner3@demo.test', 'Sulawesi Rasa Export', 'partner', ['contact' => '0433 870 415']);

        $types = collect(['Restaurant', 'Shop', 'Cafe'])->mapWithKeys(fn ($title) => [$title => Type::firstOrCreate(['title' => $title])]);
        $cuisines = collect(['Halal', 'Padang', 'Javanese', 'Balinese', 'Street food', 'Desserts', 'Groceries', 'Noodles', 'Coffee', 'Manadonese'])
            ->mapWithKeys(fn ($title) => [$title => FoodCategory::firstOrCreate(['title' => $title])]);

        $minang = $this->business('seller@demo.test', 'Dewi Kartika', $types['Restaurant'], 'minang', [
            'name' => 'Rumah Makan Minang Jaya',
            'description' => 'Padang food the way it is served in West Sumatra: slow-cooked rendang, gulai and sambal hijau, made fresh every morning in the heart of Melbourne.',
            'address' => '210 Swanston St, Melbourne VIC 3000', 'city' => 'Melbourne',
            'latitude' => -37.8113, 'longitude' => 144.9654,
            'flat_rate' => 5,
        ], ['Halal', 'Padang'], $cuisines, bank: true, monthsAgo: 11);

        $jawa = $this->business('mbok.sri@demo.test', 'Sri Lestari', $types['Restaurant'], 'jawa', [
            'name' => 'Dapur Jawa Mbok Sri',
            'description' => 'Home-style Central Javanese cooking from Mbok Sri\'s family recipes: gudeg, soto ayam and crispy tempe mendoan.',
            'address' => '85 Barkly St, Footscray VIC 3011', 'city' => 'Footscray',
            'latitude' => -37.8005, 'longitude' => 144.8990,
            'shipping_type' => 'flat_plus_per_km', 'flat_rate' => 3, 'per_km_rate' => 1, 'per_km_unit' => 1,
        ], ['Halal', 'Javanese'], $cuisines, closedOn: 'Monday', bank: true, monthsAgo: 9);

        $bali = $this->business('made@demo.test', 'Made Wirawan', $types['Restaurant'], 'bali', [
            'name' => 'Warung Pantai Bali',
            'description' => 'Bright Balinese plates by the beach: nasi campur, sate lilit and ayam betutu with house-made sambal matah.',
            'address' => '14 Acland St, St Kilda VIC 3182', 'city' => 'St Kilda',
            'latitude' => -37.8676, 'longitude' => 144.9803,
            'shipping_type' => 'per_km', 'per_km_rate' => 1.5, 'per_km_unit' => 1,
        ], ['Balinese', 'Street food'], $cuisines, monthsAgo: 7);

        $toko = $this->business('toko@demo.test', 'Hendra Gunawan', $types['Shop'], 'toko', [
            'name' => 'Toko Rempah Nusantara',
            'description' => 'Indonesian groceries in Box Hill: spices, sambal, kecap, noodles, frozen bakso and snacks from across the archipelago.',
            'address' => '9 Station St, Box Hill VIC 3128', 'city' => 'Box Hill',
            'latitude' => -37.8189, 'longitude' => 145.1218,
            'services' => ['Pickup', 'Delivery'],
            'flat_rate' => 9,
        ], ['Groceries'], $cuisines, hours: '09:00 - 19:00', monthsAgo: 10);

        $martabak = $this->business('martabak@demo.test', 'Agus Pratama', $types['Restaurant'], 'martabak', [
            'name' => 'Martabak Malam',
            'description' => 'A late-night cloud kitchen for sweet and savoury martabak. Order online and collect from Rumah Makan Minang Jaya.',
            'address' => null, 'latitude' => null, 'longitude' => null, 'city' => 'Melbourne',
            'is_virtual' => true, 'supports_delivery' => false,
            'services' => ['Pickup'],
        ], ['Street food', 'Desserts'], $cuisines, hours: '17:00 - 23:30', monthsAgo: 5);
        $martabak->pickupLocations()->sync([$minang->id]);

        $sate = $this->business('cak.har@demo.test', 'Harun Effendi', $types['Restaurant'], 'sate', [
            'name' => 'Sate Madura Cak Har',
            'description' => 'Charcoal-grilled Madura satay with thick peanut sauce, goat satay and lontong, fanned over the coals every evening in Clayton.',
            'address' => '301 Clayton Rd, Clayton VIC 3168', 'city' => 'Clayton',
            'latitude' => -37.9150, 'longitude' => 145.1290,
            'flat_rate' => 6,
        ], ['Halal', 'Street food'], $cuisines, closedOn: 'Tuesday', hours: '16:00 - 22:00', monthsAgo: 6);

        $mie = $this->business('mie.medan@demo.test', 'Liana Tan', $types['Restaurant'], 'mie', [
            'name' => 'Mie Medan Corner',
            'description' => 'Hand-tossed noodles the Medan way: mie ayam, kwetiau and bihun goreng with crunchy pangsit on the side.',
            'address' => '402 Bridge Rd, Richmond VIC 3121', 'city' => 'Richmond',
            'latitude' => -37.8191, 'longitude' => 145.0010,
            'flat_rate' => 4.5,
        ], ['Noodles', 'Street food'], $cuisines, monthsAgo: 4);

        $geprek = $this->business('geprek@demo.test', 'Rizky Ramadhan', $types['Restaurant'], 'geprek', [
            'name' => 'Ayam Geprek Juragan',
            'description' => 'Crispy fried chicken smashed into fiery sambal bawang, with rice, tahu and tempe. Pick your level from 1 to 10.',
            'address' => '128 Grattan St, Carlton VIC 3053', 'city' => 'Carlton',
            'latitude' => -37.7995, 'longitude' => 144.9620,
            'flat_rate' => 3.5,
        ], ['Halal', 'Street food'], $cuisines, monthsAgo: 3);

        $kopi = $this->business('kopi.senja@demo.test', 'Ayu Lestari', $types['Cafe'], 'kopi', [
            'name' => 'Warung Kopi Senja',
            'description' => 'Indonesian coffee and afternoon snacks in Brunswick: kopi tubruk, pisang goreng, roti bakar and lapis legit by the slice.',
            'address' => '220 Sydney Rd, Brunswick VIC 3056', 'city' => 'Brunswick',
            'latitude' => -37.7670, 'longitude' => 144.9620,
            'flat_rate' => 4,
        ], ['Coffee', 'Desserts'], $cuisines, hours: '07:30 - 17:00', monthsAgo: 2);

        $manado = $this->business('manado@demo.test', 'Linda Wenas', $types['Restaurant'], 'manado', [
            'name' => 'Dapur Manado Oma Lin',
            'description' => 'Spicy North Sulawesi home cooking in Newtown: ayam rica-rica, ikan bakar with dabu-dabu and tinutuan for breakfast.',
            'address' => '312 King St, Newtown NSW 2042', 'city' => 'Sydney',
            'latitude' => -33.8970, 'longitude' => 151.1795,
            'flat_rate' => 6,
        ], ['Manadonese'], $cuisines, closedOn: 'Monday', monthsAgo: 1);

        // Stores whose delivery orders go to a partner; the rest deliver themselves.
        // Martabak Malam is pickup only: partner goods collected at Minang Jaya.
        $toko->update(['partner_id' => $courier->id]);
        $martabak->update(['partner_id' => $courier->id]);
        $kopi->update(['partner_id' => $jawaPartner->id]);
        $manado->update(['partner_id' => $sulawesiPartner->id]);

        // Waiting for admin approval (Filament → Business approvals).
        $tini = $this->user('tini@demo.test', 'Tini Rahayu', 'customer', monthsAgo: 0);
        Business::create([
            'type_id' => $types['Restaurant']->id, 'user_id' => $tini->id, 'name' => 'Warung Nasi Bakar Bu Tini',
            'description' => 'Grilled rice parcels with chicken and sambal, cooked to order. Opening soon in Dandenong.',
            'address' => '55 Lonsdale St, Dandenong VIC 3175', 'city' => 'Dandenong', 'country' => 'Australia',
            'latitude' => -37.9875, 'longitude' => 145.2150, 'is_verified' => false, 'status_mode' => 'auto',
            'shipping_type' => 'flat', 'flat_rate' => 0, 'per_km_rate' => 0, 'per_km_unit' => 1, 'price_per_kg' => 0,
            'supports_pickup' => true, 'supports_delivery' => false, 'is_virtual' => false,
        ]);

        $this->menus($minang, $jawa, $bali, $toko, $martabak, $sate, $mie, $geprek, $kopi, $manado);

        $reviews = $this->reviewTexts();
        foreach ([
            [$minang, 46], [$jawa, 24], [$bali, 20], [$toko, 14], [$martabak, 16],
            [$sate, 18], [$mie, 15], [$geprek, 14], [$kopi, 12], [$manado, 7],
        ] as [$store, $count]) {
            $this->history($store, $count, $reviews[$store->id] ?? []);
        }
        $this->liveOrders($minang, $toko, $customer);

        // Vouchers (the stores bear the discount): one to try at checkout, one that has run out.
        Voucher::create([
            'code' => 'SELAMATDATANG', 'name' => 'Welcome offer: 15% off your first order', 'discount_type' => 'percent',
            'discount_value' => 15, 'max_discount' => 10, 'min_subtotal' => 20, 'per_customer_limit' => 1,
        ])->businesses()->attach([$minang->id, $jawa->id, $toko->id, $kopi->id]);
        Voucher::create([
            'code' => 'MERDEKA17', 'name' => 'Independence Day: A$5 off', 'discount_type' => 'fixed', 'discount_value' => 5,
            'starts_at' => now()->subMonths(4), 'ends_at' => now()->subMonths(4)->addDays(3),
        ])->businesses()->attach([$minang->id, $bali->id, $sate->id]);
        $this->order($jawa, $this->customers[4], [['Soto Ayam Lamongan', 2], ['Tempe Mendoan (5)', 1]], 'delivery', DeliveryStatus::Waiting, PaymentStatus::Pending, now()->subMinutes(40));
        $this->order($mie, $this->customers[5], [['Mie Ayam Bakso', 1], ['Pangsit Goreng (6)', 1]], 'pickup', DeliveryStatus::Waiting, PaymentStatus::Pending, now()->subMinutes(15));
        $this->order($geprek, $customer, [['Ayam Geprek Sambal Bawang', 2]], 'delivery', DeliveryStatus::Confirmed, PaymentStatus::Paid, now()->subMinutes(55), FulfilledBy::Seller);

        foreach ([$minang, $jawa, $sate] as $store) {
            $this->payouts($store);
        }

        $this->chats($minang, $bali, $mie, $customer, $admin);
        $this->content();
        $this->traffic([$minang, $jawa, $bali, $toko, $martabak, $sate, $mie, $geprek, $kopi, $manado]);

        foreach ([
            ['Order confirmed', 'Ayam Geprek Juragan accepted your order and is preparing it.', false],
            ['Order delivered', 'Your order from Rumah Makan Minang Jaya was delivered. Enjoy your meal!', true],
            ['New event near you', 'Indonesian Street Food Night is coming to Queen Victoria Market.', true],
        ] as [$title, $message, $read]) {
            Notification::create(['user_id' => $customer->id, 'title' => $title, 'message' => $message, 'url' => route('orders.index'), 'is_read' => $read]);
        }
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function user(string $email, string $name, string $role, array $extra = [], int $monthsAgo = 6): User
    {
        $user = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => self::PASSWORD, ...$extra]);
        $user->addRole($role);
        $joined = now()->subMonths($monthsAgo)->subDays(mt_rand(0, 27));
        $user->forceFill(['created_at' => $joined, 'email_verified_at' => $joined])->saveQuietly();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $cuisineNames
     * @param  Collection<string, FoodCategory>  $cuisines
     */
    private function business(
        string $ownerEmail, string $ownerName, Type $type, string $cover, array $attributes, array $cuisineNames, $cuisines,
        ?string $closedOn = null, string $hours = '11:00 - 21:30', bool $bank = false, int $monthsAgo = 6,
    ): Business {
        $owner = $this->user($ownerEmail, $ownerName, 'customer', ['contact' => '04'.mt_rand(10, 99).' '.mt_rand(100, 999).' '.mt_rand(100, 999)], $monthsAgo + 1);
        $open = collect(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'])
            ->mapWithKeys(fn ($day) => [$day => match (true) {
                $day === $closedOn => 'Closed',
                $hours === '11:00 - 21:30' && in_array($day, ['Friday', 'Saturday'], true) => '11:00 - 23:00',
                default => $hours,
            }])
            ->all();

        $business = Business::create([
            'type_id' => $type->id,
            'user_id' => $owner->id,
            'country' => 'Australia',
            'logo' => PlaceholderImage::logo($attributes['name']),
            'open_hours' => $open,
            // Demo stores stay open so the checkout can be tried at any hour.
            'status_mode' => 'manual_open',
            'services' => ['Dine In', 'Pickup', 'Delivery'],
            'contact' => [['type' => 'wa', 'details' => '+61 4'.mt_rand(10, 99).' '.mt_rand(100, 999).' '.mt_rand(100, 999)], ['type' => 'email', 'details' => $ownerEmail]],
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
        $business->forceFill(['created_at' => now()->subMonths($monthsAgo)->subDays(mt_rand(0, 27))])->saveQuietly();

        $business->food_categories()->sync(collect($cuisineNames)->map(fn ($name) => $cuisines[$name]->id));
        GalleryBusiness::create(['business_id' => $business->id, 'title' => $business->name, 'image' => $this->photo("covers/{$cover}.webp")]);

        if ($bank) {
            $business->forceFill(['payout_account_name' => $business->name, 'payout_bsb' => '063000', 'payout_account_number' => (string) mt_rand(10000000, 99999999)])->save();
        }

        Activity::create(['business_id' => $business->id, 'type' => 'product', 'title' => 'Menu published', 'description' => 'Your menu is live and customers can order online.']);

        return $business->refresh();
    }

    /** Copy a demo photo to the public disk and return its path there. */
    private function photo(string $path): string
    {
        Storage::disk('public')->put("demo/{$path}", (string) file_get_contents(__DIR__."/Demo/images/{$path}"));

        return "demo/{$path}";
    }

    private function menus(Business $minang, Business $jawa, Business $bali, Business $toko, Business $martabak, Business $sate, Business $mie, Business $geprek, Business $kopi, Business $manado): void
    {
        $this->menu($minang, [
            'Rice dishes' => [
                ['Nasi Rendang', 18.5, 'Beef rendang slow-cooked for eight hours in coconut and spices, with rice, egg, sambal and peanuts.', 'nasi-rendang'],
                ['Nasi Padang Komplit', 24, 'A little of everything from the counter: rendang, gulai, sambal ijo, greens and crackers. Great for sharing.', 'nasi-padang'],
                ['Nasi Gulai Ikan', 18, 'Fish in turmeric coconut curry with a whole red chilli, served with rice.', 'gulai-ikan'],
            ],
            'Sides' => [
                ['Gulai Nangka', 8, 'Young jackfruit curry.', 'gulai-nangka'],
                ['Perkedel Kentang (3)', 6, 'Potato fritters.', 'perkedel'],
            ],
            'Drinks' => [
                ['Teh Tarik', 5, 'Pulled milk tea, hot or iced.', 'teh-tarik'],
                ['Es Cendol', 7, 'Pandan jelly, coconut milk and palm sugar.', 'es-cendol'],
            ],
        ], [
            ['Spice level', true, 1, [['Mild', 0], ['Medium', 0], ['Pedas banget', 0]], ['Nasi Rendang', 'Nasi Padang Komplit', 'Nasi Gulai Ikan']],
            ['Extras', false, 3, [['Extra rice', 2], ['Telur balado', 3], ['Extra sambal hijau', 1.5]], ['Nasi Rendang', 'Nasi Padang Komplit', 'Nasi Gulai Ikan']],
            ['Ice', false, 1, [['Less ice', 0], ['No ice', 0]], ['Teh Tarik', 'Es Cendol']],
        ]);

        $this->menu($jawa, [
            'Mains' => [
                ['Gudeg Komplit', 19, 'Young jackfruit stewed in palm sugar and teak leaves, with chicken, egg, tofu and krecek.', 'gudeg'],
                ['Soto Ayam Lamongan', 16, 'Turmeric chicken soup with glass noodles, koya and a squeeze of lime.', 'soto-ayam'],
                ['Bakso Malang', 16.5, 'Beef meatball soup with fried and steamed dumplings.', 'bakso'],
            ],
            'Snacks' => [
                ['Tempe Mendoan (5)', 8, 'Thin tempeh fritters with sweet soy and chilli.', 'tempe-mendoan'],
                ['Tahu Isi (4)', 8, 'Fried tofu stuffed with vegetables.', 'tahu-isi'],
            ],
            'Desserts' => [
                ['Es Campur', 8.5, 'Shaved ice with grass jelly, mango, coconut and syrup.', 'es-campur'],
            ],
        ], [
            ['Spice level', true, 1, [['Not spicy', 0], ['A little', 0], ['Spicy', 0]], ['Soto Ayam Lamongan', 'Bakso Malang']],
            ['Add-ons', false, 2, [['Extra egg', 2], ['Extra krecek', 2.5]], ['Gudeg Komplit']],
        ]);

        $this->menu($bali, [
            'Plates' => [
                ['Nasi Campur Bali', 21, 'Rice with sate lilit, ayam suwir, lawar, egg and sambal matah on a banana leaf.', 'nasi-campur'],
                ['Ayam Betutu', 22, 'Chicken slow-cooked in base genep spices.', 'ayam-betutu'],
            ],
            'Satay' => [
                ['Sate Lilit (6)', 14, 'Minced fish satay on lemongrass sticks.', 'sate-lilit'],
                ['Sate Ayam (8)', 15, 'Chicken satay with peanut sauce and rice.', 'sate-ayam'],
            ],
        ], [
            ['Sambal', false, 2, [['Sambal matah', 0], ['Sambal embe', 0], ['Extra sambal', 1]], ['Nasi Campur Bali', 'Ayam Betutu', 'Sate Lilit (6)', 'Sate Ayam (8)']],
        ]);

        $this->menu($toko, [
            'Pantry' => [
                ['Kecap Manis 600 ml', 6.5, 'Sweet soy sauce.', 'kecap-manis'],
                ['Mi Goreng (5 pack)', 4.5, 'Instant fried noodles, the classic.', 'indomie'],
                ['Dried Chilli & Spices Pack', 7, 'Dried chillies, candlenuts, coriander seed and white pepper.', 'rempah'],
            ],
            'Frozen' => [
                ['Bakso Sapi 500 g', 12, 'Frozen beef meatballs for soup or frying.', 'bakso-beku'],
            ],
        ], []);

        $this->menu($martabak, [
            'Martabak' => [
                ['Martabak Manis Coklat Keju', 18, 'Thick sweet pancake with chocolate sprinkles and cheese.', 'martabak-manis'],
                ['Martabak Telur', 17, 'Crispy savoury pancake filled with egg, beef and spring onion.', 'martabak-telur'],
            ],
        ], [
            ['Size', true, 1, [['Half', -6], ['Whole', 0]], ['Martabak Manis Coklat Keju', 'Martabak Telur']],
        ]);

        $this->menu($sate, [
            'Satay' => [
                ['Sate Ayam Madura (10)', 16, 'Chicken satay with thick peanut sauce, shallots and lime.', 'sate-madura'],
                ['Sate Kambing (10)', 20, 'Goat satay with sweet soy, tomato and chilli.', 'sate-kambing'],
            ],
            'Rice & more' => [
                ['Lontong Sayur', 13, 'Rice cakes in coconut vegetable curry with egg and serundeng.', 'lontong-sayur'],
            ],
            'Drinks' => [
                ['Es Kelapa Muda', 6.5, 'Young coconut with ice and a little syrup.', 'es-kelapa'],
            ],
        ], [
            ['Served with', true, 1, [['Lontong', 0], ['Steamed rice', 0]], ['Sate Ayam Madura (10)', 'Sate Kambing (10)']],
        ]);

        $this->menu($mie, [
            'Noodles' => [
                ['Mie Ayam Bakso', 15.5, 'Springy egg noodles with soy-braised chicken, bakso and greens.', 'mie-ayam'],
                ['Mie Goreng Medan', 15, 'Wok-fried noodles with beef, cabbage and a hint of curry.', 'mie-goreng'],
                ['Kwetiau Goreng', 16, 'Flat rice noodles fried with egg, bean sprouts and fish cake.', 'kwetiau'],
                ['Bihun Goreng', 14.5, 'Fried rice vermicelli with egg ribbons and prawn crackers.', 'bihun'],
            ],
            'Sides' => [
                ['Pangsit Goreng (6)', 7, 'Crispy wontons with sweet chilli sauce.', 'pangsit'],
            ],
        ], [
            ['Noodles', false, 1, [['Extra noodles', 3]], ['Mie Ayam Bakso', 'Mie Goreng Medan']],
        ]);

        $this->menu($geprek, [
            'Ayam' => [
                ['Ayam Geprek Sambal Bawang', 14, 'Crispy chicken smashed into garlic chilli sambal, with rice and cucumber.', 'ayam-geprek'],
                ['Ayam Penyet', 15, 'Fried chicken pressed into sambal terasi, with rice, tofu and greens.', 'ayam-penyet'],
            ],
            'Extras' => [
                ['Nasi Uduk Bungkus', 9, 'Coconut rice parcel with egg, tempeh and sambal.', 'nasi-uduk'],
                ['Tahu Tempe Goreng', 6, 'Fried tofu and tempeh.', 'tahu-tempe'],
            ],
        ], [
            ['Chilli level', true, 1, [['Level 1', 0], ['Level 3', 0], ['Level 5', 0], ['Level 10', 1]], ['Ayam Geprek Sambal Bawang', 'Ayam Penyet']],
            ['Add cheese', false, 1, [['Mozzarella', 2.5]], ['Ayam Geprek Sambal Bawang']],
        ]);

        $this->menu($kopi, [
            'Coffee & drinks' => [
                ['Kopi Tubruk', 4.5, 'Strong Javanese coffee brewed with the grounds, sugar on the side.', 'kopi-tubruk'],
                ['Es Teler', 8, 'Avocado, young coconut and jackfruit with condensed milk and shaved ice.', 'es-teler'],
            ],
            'Snacks' => [
                ['Pisang Goreng (4)', 7, 'Banana fritters, crisp outside and soft inside.', 'pisang-goreng'],
                ['Roti Bakar Srikaya', 8, 'Thick toast with butter and coconut-pandan jam.', 'roti-bakar'],
                ['Lapis Legit (slice)', 6.5, 'Spiced thousand-layer cake baked layer by layer.', 'lapis-legit'],
            ],
        ], [
            ['Sugar', false, 1, [['No sugar', 0], ['Less sugar', 0]], ['Kopi Tubruk']],
        ]);

        $this->menu($manado, [
            'Mains' => [
                ['Ayam Rica-Rica', 19, 'Chicken cooked in fiery chilli, ginger, lemongrass and lime leaves.', 'ayam-rica'],
                ['Ikan Bakar Dabu-Dabu', 24, 'Grilled whole fish in banana leaf with fresh dabu-dabu salsa.', 'ikan-bakar'],
                ['Nasi Kuning Manado', 16, 'Turmeric rice with shredded spiced fish, egg and crackers.', 'nasi-kuning'],
                ['Tinutuan', 13, 'Manado vegetable porridge with pumpkin, corn and greens.', 'tinutuan'],
            ],
        ], [
            ['Spice level', true, 1, [['Sedang', 0], ['Pedas', 0], ['Pedas Manado', 0]], ['Ayam Rica-Rica', 'Ikan Bakar Dabu-Dabu']],
        ]);
    }

    /**
     * @param  array<string, list<array{0: string, 1: float, 2: string, 3: string}>>  $sections  category => [name, price, description, photo]
     * @param  list<array{0: string, 1: bool, 2: int, 3: list<array{0: string, 1: float}>, 4: list<string>}>  $groups  [name, required, max, options, products]
     */
    private function menu(Business $business, array $sections, array $groups): void
    {
        foreach ($sections as $categoryName => $items) {
            $category = Category::create(['business_id' => $business->id, 'name' => $categoryName]);

            foreach ($items as [$name, $price, $description, $photo]) {
                $product = Product::create([
                    'business_id' => $business->id,
                    'name' => $name,
                    'desc' => $description,
                    'price' => $price,
                    'stock' => mt_rand(25, 60),
                    'is_sell' => true,
                    'weight' => 0,
                    'image' => $this->photo("products/{$photo}.webp"),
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
     * Up to three months of finished orders: lunch and dinner peaks, busier
     * weekends, a few declined or refunded, and reviews on about a third.
     *
     * @param  list<array{0: int, 1: string}>  $reviews  [rating, text]
     */
    private function history(Business $store, int $count, array $reviews): void
    {
        $menu = $store->products()->pluck('name')->all();
        $reviewed = 0;
        // Newer stores only have orders since they joined.
        $days = (int) min(90, $store->created_at->diffInDays(now()) - 1);

        for ($i = 0; $i < $count; $i++) {
            $day = now()->subDays(mt_rand(1, $days));
            if ($day->isWeekend() === false && mt_rand(1, 4) === 1) {
                $day = $day->next(CarbonInterface::SATURDAY)->min(now()->subDay());
            }
            $at = mt_rand(1, 2) === 1
                ? $day->copy()->setTime(mt_rand(11, 13), mt_rand(0, 59))
                : $day->copy()->setTime(mt_rand(17, 20), mt_rand(0, 59));

            $lines = collect($menu)->shuffle(mt_rand())->take(mt_rand(1, min(3, count($menu))))
                ->map(fn ($name) => [$name, mt_rand(1, 10) > 8 ? 2 : 1])->values()->all();
            $pickup = $store->is_virtual || ! $store->supports_delivery || mt_rand(1, 3) === 1;
            $buyer = $this->customers[mt_rand(0, count($this->customers) - 1)];
            $roll = mt_rand(1, 100);

            if ($roll <= 4) {
                // Declined by the store: the card hold was released.
                $this->order($store, $buyer, $lines, $pickup ? 'pickup' : 'delivery', DeliveryStatus::Canceled, PaymentStatus::Failed, $at);

                continue;
            }

            $fulfilledBy = match (true) {
                $pickup => null,
                $store->partner_id !== null => FulfilledBy::Courier,
                default => FulfilledBy::Seller,
            };
            $review = $reviews !== [] && mt_rand(1, 100) <= 38 ? $reviews[$reviewed++ % count($reviews)] : null;

            $order = $this->order(
                $store, $buyer, $lines, $pickup ? 'pickup' : 'delivery',
                $roll <= 6 ? DeliveryStatus::Canceled : DeliveryStatus::Delivered, PaymentStatus::Paid, $at,
                $fulfilledBy, $fulfilledBy === FulfilledBy::Courier ? $store->partner : null,
                review: $roll <= 6 ? null : $review,
            );

            if ($roll <= 6) {
                // Accepted, then cancelled: refunded in full.
                $order->refunds()->create(['amount' => $order->gross_price, 'reason' => 'Store ran out of an item', 'provider_refund_id' => 're_demo_'.Str::random(14)]);
            }
        }
    }

    /**
     * Orders in every live state: the main demo store delivers its own, the
     * grocery store's deliveries are with its partner (courier portal).
     */
    private function liveOrders(Business $store, Business $partnerStore, User $customer): void
    {
        [$tom, $rina, $james] = array_slice($this->customers, 1, 3);
        $this->order($store, $customer, [['Nasi Rendang', 2], ['Es Cendol', 2]], 'delivery', DeliveryStatus::Waiting, PaymentStatus::Pending, now()->subMinutes(25), note: 'Pedas banget please!');
        $this->order($store, $tom, [['Nasi Padang Komplit', 1]], 'pickup', DeliveryStatus::Waiting, PaymentStatus::Pending, now()->subMinutes(70));
        $this->order($store, $customer, [['Nasi Gulai Ikan', 1], ['Gulai Nangka', 1]], 'delivery', DeliveryStatus::OnDelivery, PaymentStatus::Paid, now()->subHours(1), FulfilledBy::Seller);
        $this->order($partnerStore, $rina, [['Kecap Manis 600 ml', 2], ['Mi Goreng (5 pack)', 3]], 'delivery', DeliveryStatus::Assigned, PaymentStatus::Paid, now()->subHours(2), FulfilledBy::Courier, $partnerStore->partner);
        $this->order($partnerStore, $james, [['Dried Chilli & Spices Pack', 1]], 'delivery', DeliveryStatus::OnDelivery, PaymentStatus::Paid, now()->subHours(3), FulfilledBy::Courier, $partnerStore->partner);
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
            $choice = $group?->options->get(mt_rand(0, max(0, $group->options->count() - 1)));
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

        [$address, $lat, $lng] = $this->addressOf($buyer);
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
            'shipping_address' => $option === 'delivery' ? $address : ($store->address ?? 'Pickup'),
            'shipping_lat' => $option === 'delivery' ? $lat : null,
            'shipping_lng' => $option === 'delivery' ? $lng : null,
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
            $replied = $review[0] <= 3 || mt_rand(1, 10) <= 6;
            Testimonial::create([
                'order_id' => $order->id,
                'business_id' => $store->id,
                'user_id' => $buyer->id,
                'name' => $buyer->name,
                'rating' => $review[0],
                'description' => $review[1],
                'publishedAtDate' => $at->copy()->addDay(),
            ])->forceFill($replied ? [
                'reply' => $review[0] <= 3
                    ? 'Thank you for the honest feedback, and sorry it wasn\'t up to our usual standard. We\'ve passed it on to the kitchen.'
                    : ['Terima kasih banyak! See you again soon.', 'Thanks so much for ordering with us!', 'Makasih ya Kak, glad you enjoyed it!'][mt_rand(0, 2)],
                'replied_at' => $at->copy()->addDays(mt_rand(1, 3)),
                'replied_by' => $store->user_id,
            ] : [])->save();
        }

        return $order;
    }

    /**
     * A street in one of the suburbs checkout knows, so distances look right.
     *
     * @return array{0: string, 1: float, 2: float}
     */
    private function addressOf(User $buyer): array
    {
        if ($buyer->address) {
            return [$buyer->address, -37.8001, 144.9671];
        }

        $suburbs = config('marketplace.fallback_suburbs');
        $names = array_keys($suburbs);
        $suburb = $names[$buyer->id % 8];
        $street = ['Smith St', 'High St', 'Victoria St', 'Church St', 'Park St', 'Elgin St', 'Chapel St', 'Lygon St'][$buyer->id % 8];

        return [(10 + $buyer->id * 7 % 180).' '.$street.', '.$suburb, $suburbs[$suburb][0], $suburbs[$suburb][1]];
    }

    /** One payout sent for older orders, one scheduled for the last weeks. */
    private function payouts(Business $store): void
    {
        $earned = fn (int $fromDays, int $toDays) => Order::query()
            ->with('refunds')
            ->where('business_id', $store->id)
            ->whereIn('delivery_status', [DeliveryStatus::Delivered->value])
            ->whereBetween('created_at', [now()->subDays($fromDays), now()->subDays($toDays)])
            ->get()
            ->sum(fn (Order $order) => $order->sellerPayout());

        $sent = round($earned(90, 30), 2);
        $scheduled = round($earned(30, 10), 2);

        if ($sent > 0) {
            Payout::create([
                'business_id' => $store->id, 'amount' => $sent, 'status' => PayoutStatus::Paid, 'reference' => 'TOI-'.now()->subDays(28)->format('ymd').'-'.$store->id,
                'payout_date' => now()->subDays(28), 'description' => 'Orders delivered up to '.now()->subDays(30)->format('j M'),
            ]);
        }
        if ($scheduled > 0) {
            Payout::create([
                'business_id' => $store->id, 'amount' => $scheduled, 'status' => PayoutStatus::Pending, 'reference' => null,
                'payout_date' => now()->addDays(2), 'description' => 'Orders delivered '.now()->subDays(30)->format('j M').' – '.now()->subDays(10)->format('j M'),
            ]);
        }
    }

    private function chats(Business $minang, Business $bali, Business $mie, User $customer, User $support): void
    {
        $conversation = function (Business $store, User $buyer, array $lines) {
            $chat = Chat::create(['business_id' => $store->id, 'user_one_id' => $buyer->id, 'user_two_id' => $store->user_id]);
            foreach ($lines as [$fromBuyer, $text, $minutesAgo]) {
                $sender = $fromBuyer ? $buyer->id : $store->user_id;
                Message::create(['chat_id' => $chat->id, 'sender_id' => $sender, 'message' => $text, 'type' => 'text', 'is_read' => $fromBuyer || $minutesAgo > 60])
                    ->forceFill(['created_at' => now()->subMinutes($minutesAgo)])->save();
            }
        };

        $conversation($minang, $customer, [
            [true, 'Halo! Is the rendang very spicy? Ordering for my parents too.', 50],
            [false, 'Halo Kak! It\'s medium. Choose "Mild" when you order and we\'ll keep the chilli on the side.', 45],
            [true, 'Perfect, terima kasih 🙏', 40],
        ]);
        $conversation($bali, $customer, [
            [true, 'Hi, do you cater for office lunches? About 15 people next Friday.', 60 * 26],
            [false, 'Hi Sari! Yes we do. Nasi campur boxes are A$19 each for 10+, with sate lilit included.', 60 * 25],
            [true, 'Sounds great, I\'ll confirm by Wednesday.', 60 * 24],
        ]);
        $conversation($mie, $this->customers[5], [
            [true, 'Can I get the mie ayam without spring onion?', 30],
            [false, 'Of course, just add it in the note at checkout 👍', 22],
        ]);

        $help = Chat::create(['business_id' => null, 'user_one_id' => $customer->id, 'user_two_id' => $support->id]);
        Message::create(['chat_id' => $help->id, 'sender_id' => $support->id, 'message' => 'Welcome to Taste of Indonesia! Message us here if you need help with an order.', 'type' => 'text', 'is_read' => true]);
    }

    /**
     * Reviews per store, cycled through as orders get reviewed.
     *
     * @return array<int, list<array{0: int, 1: string}>> business id => [rating, text]
     */
    private function reviewTexts(): array
    {
        $byName = fn (string $name) => Business::where('name', $name)->value('id');

        return [
            $byName('Rumah Makan Minang Jaya') => [
                [5, 'Rendangnya juara! Tender, rich and properly spicy. Reminds me of home.'],
                [5, 'Nasi Padang komplit is huge, easily feeds two. The sambal ijo is addictive.'],
                [4, 'Delicious gulai ikan. Delivery took a little longer than expected but the food was still hot.'],
                [5, 'Es cendol is the perfect end to a Padang feast.'],
                [3, 'Food was good but my extra rice was missing from the order.'],
                [5, 'Best rendang I\'ve had in Melbourne, no contest.'],
                [4, 'Great flavours. Would love a slightly bigger portion of gulai nangka.'],
                [5, 'Ordered for a family dinner, everyone loved it. Will order again.'],
            ],
            $byName('Dapur Jawa Mbok Sri') => [
                [5, 'Kuahnya seger banget, just like in Surabaya. Arrived hot.'],
                [5, 'The gudeg is sweet and rich, exactly how my mum makes it.'],
                [4, 'Bakso was great, the broth could use a bit more pepper for my taste.'],
                [5, 'Tempe mendoan crispy even after delivery. Impressive!'],
                [3, 'Soto was tasty but quite oily this time.'],
            ],
            $byName('Warung Pantai Bali') => [
                [4, 'Great sambal matah. Pickup was quick.'],
                [5, 'Sate lilit is beautiful, so fragrant with the lemongrass.'],
                [5, 'Ayam betutu is the real deal. Took me straight back to Ubud.'],
                [2, 'Nasi campur was cold when it arrived and the sambal was missing.'],
            ],
            $byName('Toko Rempah Nusantara') => [
                [5, 'Finally a place that has proper kecap manis and frozen bakso. Fast delivery.'],
                [4, 'Good range, prices are fair. Would like more krupuk options.'],
            ],
            $byName('Martabak Malam') => [
                [5, 'Martabak manisnya tebal dan legit!'],
                [5, 'Martabak telur is crispy and packed with filling. Perfect late-night snack.'],
                [4, 'Delicious, but I wish they opened a bit earlier.'],
            ],
            $byName('Sate Madura Cak Har') => [
                [5, 'Smoky, juicy satay and the peanut sauce is thick and nutty. Mantap!'],
                [5, 'Sate kambing tender, no gamey smell at all.'],
                [4, 'Lontong sayur was lovely. A bit of a wait on Friday night but worth it.'],
            ],
            $byName('Mie Medan Corner') => [
                [5, 'Mie ayam with the perfect chew. The pangsit are a must.'],
                [4, 'Kwetiau goreng has real wok hei. Generous portion.'],
                [5, 'Tastes exactly like the noodle stalls in Medan.'],
            ],
            $byName('Ayam Geprek Juragan') => [
                [5, 'Level 5 already made me cry, in a good way 😅'],
                [4, 'Crispy chicken, great sambal. Rice portion could be bigger.'],
                [5, 'Cheap, filling and really tasty. My go-to uni lunch.'],
            ],
            $byName('Warung Kopi Senja') => [
                [5, 'Kopi tubruk strong and smooth. Pisang goreng perfectly crispy.'],
                [5, 'The lapis legit is incredible, so many layers.'],
            ],
            $byName('Dapur Manado Oma Lin') => [
                [5, 'Rica-rica is properly hot and fragrant. Finally Manado food in Sydney!'],
                [4, 'Ikan bakar was lovely, the dabu-dabu really makes it.'],
            ],
        ];
    }

    private function content(): void
    {
        $articles = [
            ['A beginner\'s guide to Padang food in Melbourne', 'news-padang', 'Rendang, gulai, ayam pop: what to order the first time you walk into a nasi Padang restaurant, and how the "hidang" style of serving works.'],
            ['Five Indonesian pantry staples worth keeping at home', 'news-pantry', 'Kecap manis, sambal oelek, terasi, candlenuts and palm sugar: what each one does and where to find them in Melbourne.'],
            ['Meet the cooks behind Melbourne\'s Javanese kitchens', 'news-cooks', 'From gudeg to soto, three family kitchens on keeping their grandmothers\' recipes alive in Australia.'],
        ];
        foreach ($articles as $i => [$title, $photo, $summary]) {
            News::create([
                'title' => $title,
                'image_news' => $this->photo("content/{$photo}.webp"),
                'writer' => 'Taste of Indonesia team',
                'time_read' => 3 + $i,
                'date_published' => now()->subDays(5 + $i * 9),
                'desc' => "<p>{$summary}</p><h2>Where to start</h2><p>Ask the staff what came out of the kitchen this morning, and don't skip the sambal.</p><ul><li>Order a mix of dishes to share.</li><li>Eat with rice and your right hand if you like.</li></ul>",
                'meta_keywords' => 'Indonesian food, Melbourne',
                'status' => 'published',
            ]);
        }

        $events = [
            ['Indonesian Street Food Night', 'event-night-market', 'Night market', 'Queen Victoria Market', '513 Elizabeth St, Melbourne VIC 3000', 12],
            ['Rendang Cooking Class', 'event-cooking-class', 'Workshop', 'Rumah Makan Minang Jaya', '210 Swanston St, Melbourne VIC 3000', 26],
            ['Festival Nusantara 2026', 'event-festival', 'Food Festival', 'Federation Square', 'Swanston St & Flinders St, Melbourne VIC 3000', -20],
        ];
        foreach ($events as [$title, $photo, $kind, $place, $street, $inDays]) {
            $start = now()->addDays($inDays)->setTime(17, 0);
            Events::create([
                'title' => $title,
                'place_name' => $place,
                'street_name' => $street,
                'type_events' => $kind,
                'date_events' => $start->format('l j F').' from 5PM to 10PM',
                'start_time' => $start,
                'end_time' => $start->copy()->setTime(22, 0),
                'image_events' => $this->photo("content/{$photo}.webp"),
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

    /**
     * Thirty days of page views for the admin charts, peaking around meals.
     * IPs are from the documentation ranges (RFC 5737), not real visitors.
     *
     * @param  list<Business>  $stores
     */
    private function traffic(array $stores): void
    {
        $paths = ['/', '/', '/store-and-restaurant', '/news', '/login', ...array_map(fn (Business $store) => '/business/'.$store->slug, $stores)];
        $agents = [
            'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0 Safari/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_6) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Safari/605.1.15',
            'Mozilla/5.0 (Linux; Android 15) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0 Mobile Safari/537.36',
        ];
        $hourWeight = [1, 1, 0, 0, 0, 0, 1, 2, 3, 3, 4, 7, 9, 8, 5, 4, 5, 7, 9, 8, 6, 4, 2, 1];
        $rows = [];

        for ($d = 29; $d >= 0; $d--) {
            $day = now()->subDays($d)->startOfDay();
            $views = (int) round(mt_rand(60, 110) * ($day->isWeekend() ? 1.4 : 1) * (1 + (29 - $d) / 60));

            for ($v = 0; $v < $views; $v++) {
                do {
                    $hour = mt_rand(0, 23);
                } while (mt_rand(0, 9) >= $hourWeight[$hour]);

                $at = $day->copy()->setTime($hour, mt_rand(0, 59), mt_rand(0, 59));
                if ($at->isFuture()) {
                    continue;
                }

                $rows[] = [
                    'ip_address' => ['203.0.113.', '198.51.100.', '192.0.2.'][mt_rand(0, 2)].mt_rand(1, 254),
                    'url' => url($paths[mt_rand(0, count($paths) - 1)]),
                    'user_agent' => $agents[mt_rand(0, count($agents) - 1)],
                    'created_at' => $at,
                    'updated_at' => $at,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('traffic_logs')->insert($chunk);
        }
    }
}
