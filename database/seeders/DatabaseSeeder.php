<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Plan;
use App\Models\QrCode;
use App\Models\QrScan;
use App\Models\Restaurant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->plans();
        $this->demoRestaurant();
        $this->demoRestaurantUrbanBites();
        $this->demoRestaurantMithai();
    }

    protected function plans(): void
    {
        $plans = [
            ['slug' => 'free',    'name' => 'Free',    'price' => 0,    'max_items' => 10,   'features' => ['1 QR code', 'WhatsApp ordering']],
            ['slug' => 'basic',   'name' => 'Basic',   'price' => 1500, 'max_items' => 50,   'features' => ['5 QR codes', 'Analytics', 'Reviews']],
            ['slug' => 'pro',     'name' => 'Pro',     'price' => 3000, 'max_items' => null, 'features' => ['Unlimited QRs', 'PDF export', 'Priority support']],
            ['slug' => 'premium', 'name' => 'Premium', 'price' => 6000, 'max_items' => null, 'features' => ['Custom domain', 'Multi-location', 'White-label']],
        ];

        foreach ($plans as $i => $plan) {
            Plan::updateOrCreate(
                ['slug' => $plan['slug']],
                [
                    'name'          => $plan['name'],
                    'price'         => $plan['price'],
                    'billing_cycle' => 'monthly',
                    'max_items'     => $plan['max_items'],
                    'features'      => $plan['features'],
                    'is_active'     => true,
                    'sort_order'    => $i,
                ]
            );
        }
    }

    protected function demoRestaurant(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'owner@qrmenu.test'],
            [
                'name'     => 'Faisal Ahmed',
                'password' => Hash::make('password'),
            ]
        );

        $restaurant = Restaurant::updateOrCreate(
            ['user_id' => $user->id],
            [
                'name'          => 'Lahore Karahi House',
                'slug'          => 'lahore-karahi-house',
                'phone'         => '+923001234567',
                'whatsapp'      => '+923001234567',
                'address'       => 'Main Boulevard, Gulberg III',
                'city'          => 'Lahore',
                'description'   => 'Authentic Lahori karahi, biryani and BBQ — slow-cooked, generously spiced.',
                'theme'         => 'modern',
                'plan_type'     => 'basic',
                'trial_ends_at' => now()->addDays(14),
                'is_active'     => true,
            ]
        );

        $this->demoQrCodes($restaurant);
        $this->demoMenu($restaurant);
        $this->demoReviews($restaurant);
        $this->demoScans($restaurant);
    }

    protected function demoQrCodes(Restaurant $restaurant): void
    {
        $labels = ['Main menu', 'Table 1', 'Table 2', 'Table 3', 'Takeaway counter'];
        foreach ($labels as $label) {
            QrCode::firstOrCreate(
                ['restaurant_id' => $restaurant->id, 'label' => $label],
                ['is_active' => true]
            );
        }
    }

    protected function demoScans(Restaurant $restaurant): void
    {
        // Only seed if we have fewer than 100 scans — keeps reruns cheap
        if ($restaurant->scans()->count() >= 100) {
            return;
        }

        $qrs = $restaurant->qrCodes()->where('is_active', true)->get();
        if ($qrs->isEmpty()) return;

        // Realistic weighting: Main menu + Table 1 get most traffic
        $weighted = [];
        foreach ($qrs as $qr) {
            $weight = match (true) {
                str_contains(strtolower($qr->label), 'main')      => 40,
                str_contains(strtolower($qr->label), 'table 1')   => 25,
                str_contains(strtolower($qr->label), 'takeaway')  => 20,
                default                                            => 15,
            };
            for ($i = 0; $i < $weight; $i++) $weighted[] = $qr;
        }

        $agents = [
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Safari/604.1',
            'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 Chrome/119.0 Mobile Safari/537.36',
            'Mozilla/5.0 (Linux; Android 12; SM-G998B) AppleWebKit/537.36 Chrome/118.0',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 16_5) WhatsApp/2.23',
        ];
        $ips = ['39.34.12.5', '182.178.44.21', '119.160.74.90', '202.163.75.10', '39.53.22.8'];

        $counts = [];

        // Spread 300 scans over the last 30 days with weekend spikes
        foreach (range(0, 29) as $daysAgo) {
            $day = now()->subDays($daysAgo);
            // Weekend = busier. Friday/Saturday especially.
            $base = match ((int) $day->dayOfWeek) {
                5, 6 => random_int(18, 28),
                0    => random_int(12, 18),
                default => random_int(5, 14),
            };

            for ($i = 0; $i < $base; $i++) {
                $qr = $weighted[array_rand($weighted)];
                $counts[$qr->id] = ($counts[$qr->id] ?? 0) + 1;

                QrScan::create([
                    'qr_code_id'    => $qr->id,
                    'restaurant_id' => $restaurant->id,
                    'ip'            => $ips[array_rand($ips)],
                    'user_agent'    => $agents[array_rand($agents)],
                    'scanned_at'    => $day->copy()
                        ->setTime(random_int(11, 22), random_int(0, 59), random_int(0, 59)),
                ]);
            }
        }

        // Sync the denormalized scan_count on each QR
        foreach ($counts as $qrId => $count) {
            QrCode::where('id', $qrId)->update(['scan_count' => $count]);
        }
    }

    protected function demoRestaurantUrbanBites(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'urban@qrmenu.test'],
            ['name' => 'Zara Imran', 'password' => Hash::make('password')]
        );

        $restaurant = Restaurant::updateOrCreate(
            ['user_id' => $user->id],
            [
                'name'          => 'Urban Bites Cafe',
                'slug'          => 'urban-bites-cafe',
                'phone'         => '+923009988776',
                'whatsapp'      => '+923009988776',
                'address'       => 'Y-Block, DHA Phase 3',
                'city'          => 'Lahore',
                'description'   => 'Burgers, wraps, and specialty coffee — crafted fresh, served fast.',
                'theme'         => 'minimal',
                'plan_type'     => 'pro',
                'trial_ends_at' => null,
                'is_active'     => true,
            ]
        );

        QrCode::firstOrCreate(['restaurant_id' => $restaurant->id, 'label' => 'Main menu'], ['is_active' => true]);

        $menu = [
            'Burgers' => [
                ['name' => 'Classic Beef Burger',  'price' => 650, 'desc' => 'Smashed beef, cheddar, pickles, house sauce.', 'featured' => true],
                ['name' => 'Chicken Zinger',       'price' => 580, 'desc' => 'Crispy fillet, spicy mayo, iceberg lettuce.'],
                ['name' => 'Double Cheese Smash',  'price' => 890, 'desc' => 'Two smashed patties, double cheese, caramelized onion.'],
                ['name' => 'Mushroom Melt',        'price' => 720, 'desc' => 'Grilled mushroom, swiss, rosemary aioli.'],
            ],
            'Wraps' => [
                ['name' => 'Chicken Caesar Wrap',  'price' => 520, 'desc' => 'Grilled chicken, romaine, parmesan, caesar dressing.'],
                ['name' => 'Falafel Wrap',         'price' => 450, 'desc' => 'Chickpea falafel, tahini, pickled onion.'],
                ['name' => 'Beef Shawarma Wrap',   'price' => 580, 'desc' => 'Slow-roasted beef, garlic sauce, pickles.'],
            ],
            'Fries & Sides' => [
                ['name' => 'Classic Fries',        'price' => 220],
                ['name' => 'Loaded Cheese Fries',  'price' => 380, 'desc' => 'Cheddar, jalapeños, sour cream.'],
                ['name' => 'Onion Rings',          'price' => 280],
            ],
            'Shakes' => [
                ['name' => 'Oreo Shake',           'price' => 420, 'desc' => 'Oreo crumbs blended with vanilla ice cream.', 'featured' => true],
                ['name' => 'Chocolate Shake',      'price' => 400],
                ['name' => 'Strawberry Shake',     'price' => 420],
            ],
            'Coffee' => [
                ['name' => 'Flat White',           'price' => 350],
                ['name' => 'Iced Latte',           'price' => 380],
                ['name' => 'Espresso',             'price' => 250],
                ['name' => 'Cortado',              'price' => 320, 'desc' => 'Single shot, warm milk.'],
            ],
        ];

        foreach (array_keys($menu) as $catIndex => $catName) {
            $category = Category::updateOrCreate(
                ['restaurant_id' => $restaurant->id, 'name' => $catName],
                ['sort_order' => $catIndex, 'is_active' => true]
            );
            foreach ($menu[$catName] as $i => $item) {
                MenuItem::updateOrCreate(
                    ['category_id' => $category->id, 'name' => $item['name']],
                    [
                        'description'  => $item['desc']   ?? null,
                        'price'        => $item['price'],
                        'is_featured'  => $item['featured']    ?? false,
                        'is_available' => ! ($item['unavailable'] ?? false),
                        'sort_order'   => $i,
                    ]
                );
            }
        }
    }

    protected function demoRestaurantMithai(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'mithai@qrmenu.test'],
            ['name' => 'Usman Tariq', 'password' => Hash::make('password')]
        );

        $restaurant = Restaurant::updateOrCreate(
            ['user_id' => $user->id],
            [
                'name'          => 'Mithai & Chai Corner',
                'slug'          => 'mithai-chai-corner',
                'phone'         => '+923331122334',
                'whatsapp'      => '+923331122334',
                'address'       => 'Anarkali Bazaar',
                'city'          => 'Lahore',
                'description'   => 'Traditional Lahori mithai and slow-brewed doodh patti, served since 1982.',
                'theme'         => 'classic',
                'plan_type'     => 'basic',
                'trial_ends_at' => null,
                'is_active'     => true,
            ]
        );

        QrCode::firstOrCreate(['restaurant_id' => $restaurant->id, 'label' => 'Main menu'], ['is_active' => true]);

        $menu = [
            'Chai' => [
                ['name' => 'Doodh Patti',         'price' => 180, 'desc' => 'Strong tea brewed slowly in whole milk.', 'featured' => true],
                ['name' => 'Kashmiri Chai',       'price' => 220, 'desc' => 'Pink salt tea with pistachios and almonds.'],
                ['name' => 'Karak Chai',          'price' => 160, 'desc' => 'Bold, cardamom-forward.'],
                ['name' => 'Green Tea',           'price' => 140],
            ],
            'Mithai' => [
                ['name' => 'Gulab Jamun (2 pcs)',     'price' => 200, 'desc' => 'Warm milk dumplings in rose syrup.'],
                ['name' => 'Barfi (4 pcs)',           'price' => 380, 'desc' => 'Classic milk fudge with pistachio.'],
                ['name' => 'Jalebi (quarter kg)',     'price' => 450, 'desc' => 'Crispy golden spirals in saffron syrup.', 'featured' => true],
                ['name' => 'Rasgulla (2 pcs)',        'price' => 220],
                ['name' => 'Cham Cham (3 pcs)',       'price' => 320],
            ],
            'Snacks' => [
                ['name' => 'Samosa (2 pcs)',      'price' => 120, 'desc' => 'Hand-folded, fried to order.'],
                ['name' => 'Dahi Bhalla',         'price' => 250, 'desc' => 'Lentil dumplings in yogurt with tamarind.'],
                ['name' => 'Pakora Platter',      'price' => 280],
            ],
            'Cold Drinks' => [
                ['name' => 'Rooh Afza Sharbat',   'price' => 160, 'desc' => 'Chilled rose sherbet with milk.'],
                ['name' => 'Lassi',               'price' => 220, 'desc' => 'Thick, sweet yogurt drink.'],
                ['name' => 'Lemon Soda',          'price' => 140],
            ],
        ];

        foreach (array_keys($menu) as $catIndex => $catName) {
            $category = Category::updateOrCreate(
                ['restaurant_id' => $restaurant->id, 'name' => $catName],
                ['sort_order' => $catIndex, 'is_active' => true]
            );
            foreach ($menu[$catName] as $i => $item) {
                MenuItem::updateOrCreate(
                    ['category_id' => $category->id, 'name' => $item['name']],
                    [
                        'description'  => $item['desc']   ?? null,
                        'price'        => $item['price'],
                        'is_featured'  => $item['featured']    ?? false,
                        'is_available' => ! ($item['unavailable'] ?? false),
                        'sort_order'   => $i,
                    ]
                );
            }
        }

        Review::firstOrCreate(
            ['restaurant_id' => $restaurant->id, 'customer_name' => 'Noor', 'rating' => 5],
            ['comment' => 'The jalebi here has no match in Lahore. Always fresh and hot.', 'ip' => '127.0.0.1', 'is_approved' => true]
        );
    }

    protected function demoReviews(Restaurant $restaurant): void
    {
        $reviews = [
            ['name' => 'Hassan A.',   'rating' => 5, 'comment' => 'Best karahi in Gulberg. The meat falls off the bone. Will be back.',            'days' => 2],
            ['name' => 'Sara K.',     'rating' => 5, 'comment' => 'Ordered the chicken biryani for a family gathering — everyone loved it.',       'days' => 5],
            ['name' => 'Ahmed',       'rating' => 4, 'comment' => 'Great food, tight on space but the mutton karahi is worth the wait.',           'days' => 9],
            ['name' => 'Zara',        'rating' => 5, 'comment' => 'Seekh kebabs were juicy and perfectly seasoned.',                                'days' => 14],
            ['name' => null,          'rating' => 4, 'comment' => 'Authentic flavours, price point is fair for the portion sizes.',                'days' => 21],
            ['name' => 'Bilal Q.',    'rating' => 5, 'comment' => null,                                                                             'days' => 28],
        ];

        foreach ($reviews as $r) {
            Review::updateOrCreate(
                [
                    'restaurant_id' => $restaurant->id,
                    'customer_name' => $r['name'],
                    'rating'        => $r['rating'],
                    'comment'       => $r['comment'],
                ],
                [
                    'ip'          => '127.0.0.1',
                    'is_approved' => true,
                    'created_at'  => now()->subDays($r['days']),
                    'updated_at'  => now()->subDays($r['days']),
                ]
            );
        }
    }

    protected function demoMenu(Restaurant $restaurant): void
    {
        $menu = [
            'BBQ' => [
                ['name' => 'Seekh Kebab (4 pcs)', 'price' => 850,  'desc' => 'Char-grilled minced beef with fresh herbs.', 'featured' => true],
                ['name' => 'Chicken Tikka',       'price' => 950,  'desc' => 'Marinated overnight, cooked in the tandoor.'],
                ['name' => 'Beef Bihari Kebab',   'price' => 750,  'desc' => 'Slow-cooked beef strips on skewers.'],
                ['name' => 'Malai Boti',          'price' => 1100, 'desc' => 'Creamy chicken pieces marinated in yogurt and cream.'],
                ['name' => 'Mutton Chops',        'price' => 1800, 'desc' => 'Tender mutton chops, house spice blend.', 'unavailable' => true],
            ],
            'Karahi' => [
                ['name' => 'Chicken Karahi (Full)', 'price' => 1800, 'desc' => 'Traditional Lahori karahi — bone-in chicken, tomato, green chilli. Serves 3–4.', 'featured' => true],
                ['name' => 'Mutton Karahi',         'price' => 2400, 'desc' => 'Slow-cooked mutton with signature house masala.'],
                ['name' => 'Chicken White Karahi',  'price' => 1950, 'desc' => 'Creamy white karahi — yogurt, cashew, green chilli.'],
                ['name' => 'Karahi Gosht',          'price' => 2200, 'desc' => 'Beef karahi with roasted whole spices.'],
            ],
            'Biryani' => [
                ['name' => 'Chicken Biryani', 'price' => 550, 'desc' => 'Long-grain basmati, fried onions, house masala.'],
                ['name' => 'Beef Biryani',    'price' => 650, 'desc' => 'Slow-cooked beef, saffron rice, raita on the side.'],
                ['name' => 'Sindhi Biryani',  'price' => 700, 'desc' => 'Spicier Sindhi-style with potatoes and plums.'],
            ],
            'Drinks' => [
                ['name' => 'Fresh Lassi',     'price' => 250, 'desc' => 'Salted yogurt drink with cumin.'],
                ['name' => 'Sweet Lassi',     'price' => 280, 'desc' => 'Traditional sweetened yogurt drink.'],
                ['name' => 'Mineral Water',   'price' => 60],
                ['name' => 'Coke / Sprite',   'price' => 180],
            ],
            'Desserts' => [
                ['name' => 'Gulab Jamun (2 pcs)', 'price' => 350, 'desc' => 'Warm milk dumplings in rose syrup.'],
                ['name' => 'Kheer',               'price' => 380, 'desc' => 'Slow-cooked rice pudding with cardamom.'],
                ['name' => 'Gajar ka Halwa',      'price' => 420, 'desc' => 'Winter carrot halwa with pistachios.'],
            ],
        ];

        foreach (array_keys($menu) as $catIndex => $catName) {
            $category = Category::updateOrCreate(
                ['restaurant_id' => $restaurant->id, 'name' => $catName],
                ['sort_order' => $catIndex, 'is_active' => true]
            );

            foreach ($menu[$catName] as $itemIndex => $item) {
                MenuItem::updateOrCreate(
                    ['category_id' => $category->id, 'name' => $item['name']],
                    [
                        'description'  => $item['desc']   ?? null,
                        'price'        => $item['price'],
                        'is_featured'  => $item['featured']    ?? false,
                        'is_available' => ! ($item['unavailable'] ?? false),
                        'sort_order'   => $itemIndex,
                    ]
                );
            }
        }
    }
}
