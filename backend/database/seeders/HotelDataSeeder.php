<?php

namespace Database\Seeders;

use App\Domain\Billing\Models\Folio;
use App\Domain\Billing\Models\NightAudit;
use App\Domain\Billing\Services\FolioService;
use App\Domain\Billing\Services\PaymentService;
use App\Domain\Dining\Models\MenuItem;
use App\Domain\Dining\Models\Order;
use App\Domain\Dining\Models\OrderItem;
use App\Domain\Dining\Models\Outlet;
use App\Domain\Dining\Models\ServicesBooking;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\InventoryItem;
use App\Domain\Housekeeping\Models\MaintenanceTicket;
use App\Domain\Housekeeping\Models\PurchaseOrder;
use App\Domain\Housekeeping\Models\Supplier;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\BookingRoom;
use App\Domain\Reservations\Models\ConciergeMessage;
use App\Domain\Reservations\Models\Guest;
use App\Domain\Reservations\Models\LoyaltyAccount;
use App\Domain\Reservations\Models\RatePlan;
use App\Domain\Reservations\Models\Review;
use App\Domain\Reservations\Models\Room;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Shared\Services\AuditService;
use App\Domain\Shared\Services\NotificationService;
use App\Domain\Staff\Models\Setting;
use App\Domain\Staff\Models\StaffShift;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class HotelDataSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('Password123!');

        // 1. Seed staff & guest accounts across all 8 roles
        $users = [
            'admin' => User::create([
                'name' => 'Amara Okafor',
                'email' => 'admin@maisonaurelia.com',
                'phone' => '+234 803 555 0101',
                'department' => 'Executive Office',
                'avatar_key' => 'staff_avatar_1',
                'password' => $password,
                'email_verified_at' => now(),
            ]),
            'manager' => User::create([
                'name' => 'Chidi Nwosu',
                'email' => 'manager@maisonaurelia.com',
                'phone' => '+234 803 555 0102',
                'department' => 'General Management',
                'avatar_key' => 'staff_avatar_2',
                'password' => $password,
                'email_verified_at' => now(),
            ]),
            'accountant' => User::create([
                'name' => 'Folake Adeyemi',
                'email' => 'accountant@maisonaurelia.com',
                'phone' => '+234 803 555 0103',
                'department' => 'Finance & Audit',
                'avatar_key' => 'staff_avatar_3',
                'password' => $password,
                'email_verified_at' => now(),
            ]),
            'front_desk' => User::create([
                'name' => 'Tunde Bakare',
                'email' => 'frontdesk@maisonaurelia.com',
                'phone' => '+234 803 555 0104',
                'department' => 'Front Office',
                'avatar_key' => 'staff_avatar_4',
                'password' => $password,
                'email_verified_at' => now(),
            ]),
            'housekeeping' => User::create([
                'name' => 'Zainab Bello',
                'email' => 'housekeeping@maisonaurelia.com',
                'phone' => '+234 803 555 0105',
                'department' => 'Housekeeping',
                'avatar_key' => 'staff_avatar_1',
                'password' => $password,
                'email_verified_at' => now(),
            ]),
            'restaurant' => User::create([
                'name' => 'Laurent Moreau',
                'email' => 'restaurant@maisonaurelia.com',
                'phone' => '+234 803 555 0106',
                'department' => 'Culinary & Dining',
                'avatar_key' => 'staff_avatar_2',
                'password' => $password,
                'email_verified_at' => now(),
            ]),
            'maintenance' => User::create([
                'name' => 'Emeka Eze',
                'email' => 'maintenance@maisonaurelia.com',
                'phone' => '+234 803 555 0107',
                'department' => 'Engineering',
                'avatar_key' => 'staff_avatar_4',
                'password' => $password,
                'email_verified_at' => now(),
            ]),
            'guest' => User::create([
                'name' => 'Nadia Vance',
                'email' => 'guest@maisonaurelia.com',
                'phone' => '+234 809 555 0190',
                'department' => null,
                'avatar_key' => 'avatar_default',
                'password' => $password,
                'email_verified_at' => now(),
            ]),
        ];

        foreach ($users as $role => $user) {
            $user->assignRole($role);
        }

        // 2. Room Types & Rooms
        $roomTypesData = [
            [
                'slug' => 'courtyard-deluxe',
                'name' => 'Courtyard Deluxe Room',
                'subtitle' => 'Quiet garden light, walnut millwork, limestone bath',
                'description' => 'Overlooking the olive courtyard, the Courtyard Deluxe balances hand-trowelled plaster walls, bespoke Nigerian walnut joinery, and a deep limestone soaking tub.',
                'max_adults' => 2,
                'max_children' => 1,
                'size_sqm' => 44,
                'bed_configuration' => '1 King Bed (Egyptian 600TC linen)',
                'base_rate' => 220000,
                'amenities' => ['Private espresso bar', 'Limestone rain shower', 'Acoustic glazing', 'Automated linen drapery', '24-hour in-suite dining'],
                'image_keys' => ['room_deluxe_1', 'room_deluxe_2', 'room_deluxe_3', 'room_deluxe_4', 'room_deluxe_5'],
                'is_featured' => true,
                'sort_order' => 1,
                'numbers' => ['101', '102', '103', '104', '105', '106'],
                'floor' => 1,
            ],
            [
                'slug' => 'lagoon-terrace',
                'name' => 'Lagoon Terrace King',
                'subtitle' => 'Private loggia facing the Ikoyi water',
                'description' => 'Generous floor-to-ceiling openings lead to a shaded travertine balcony overlooking the lagoon canopy, paired with a sculptural reading alcove.',
                'max_adults' => 2,
                'max_children' => 1,
                'size_sqm' => 56,
                'bed_configuration' => '1 California King Bed',
                'base_rate' => 295000,
                'amenities' => ['Private travertine terrace', 'Freestanding soaking tub', 'Dyson haircare', 'Sommelier minibar', 'Complimentary garment pressing'],
                'image_keys' => ['room_terrace_1', 'room_terrace_2', 'room_terrace_3', 'room_terrace_4', 'room_terrace_5'],
                'is_featured' => true,
                'sort_order' => 2,
                'numbers' => ['201', '202', '203', '204', '205', '206'],
                'floor' => 2,
            ],
            [
                'slug' => 'ikoyi-conservatory-suite',
                'name' => 'Ikoyi Conservatory Suite',
                'subtitle' => 'Separate salon, dining nook & dressing gallery',
                'description' => 'Designed for extended retreats, the Conservatory Suite frames mature palms through curved bronze casements with a private dining salon for four.',
                'max_adults' => 3,
                'max_children' => 2,
                'size_sqm' => 82,
                'bed_configuration' => '1 King Bed + Salon Daybed',
                'base_rate' => 440000,
                'amenities' => ['Separate living salon', 'Private dining table for 4', 'Walk-in cedar wardrobe', 'Chauffeur airport transfer', 'Priority spa concierge'],
                'image_keys' => ['room_suite_1', 'room_suite_2', 'room_suite_3', 'room_suite_4', 'room_suite_5'],
                'is_featured' => true,
                'sort_order' => 3,
                'numbers' => ['301', '302', '303', '304'],
                'floor' => 3,
            ],
            [
                'slug' => 'bourdillon-corner-suite',
                'name' => 'Bourdillon Corner Suite',
                'subtitle' => 'Dual-aspect panorama, library study & steam shower',
                'description' => 'Commanding two sunlit exposures above Bourdillon Crescent, complete with a curated art library, stone fireplace hearth, and private steam sanctuary.',
                'max_adults' => 3,
                'max_children' => 2,
                'size_sqm' => 104,
                'bed_configuration' => '1 Grand King Bed',
                'base_rate' => 580000,
                'amenities' => ['Private steam hammam', 'Curated library study', 'Bang & Olufsen acoustics', 'Private bar cart', 'Dedicated butler desk'],
                'image_keys' => ['room_corner_1', 'room_corner_2', 'room_corner_3', 'room_corner_4', 'room_corner_5'],
                'is_featured' => false,
                'sort_order' => 4,
                'numbers' => ['401', '402', '403', '404'],
                'floor' => 4,
            ],
            [
                'slug' => 'aurelia-penthouse-residence',
                'name' => 'Aurelia Penthouse Residence',
                'subtitle' => 'Full-floor rooftop sanctuary with plunge terrace',
                'description' => 'Our crown residence spans the fifth floor with a private travertine plunge terrace, chef pantry, two bedrooms, and discreet private lift access.',
                'max_adults' => 4,
                'max_children' => 2,
                'size_sqm' => 185,
                'bed_configuration' => '2 King Bedrooms',
                'base_rate' => 1150000,
                'amenities' => ['Private plunge terrace', 'Private chef kitchen', 'Dedicated butler', 'Return chauffeur Rolls transfer', 'Private spa suite access'],
                'image_keys' => ['room_penthouse_1', 'room_penthouse_2', 'room_penthouse_3', 'room_penthouse_4', 'room_penthouse_5'],
                'is_featured' => true,
                'sort_order' => 5,
                'numbers' => ['501', '502', '503', '504'],
                'floor' => 5,
            ],
        ];

        $roomsByNumber = [];
        $roomTypesBySlug = [];
        foreach ($roomTypesData as $rtData) {
            $numbers = $rtData['numbers'];
            $floor = $rtData['floor'];
            unset($rtData['numbers'], $rtData['floor']);

            $rt = RoomType::create($rtData);
            $roomTypesBySlug[$rt->slug] = $rt;

            foreach ($numbers as $idx => $num) {
                $status = match (true) {
                    $num === '204' => 'out_of_order',
                    $idx % 4 === 3 => 'dirty',
                    $idx % 2 === 0 => 'inspected',
                    default => 'clean',
                };
                $roomsByNumber[$num] = Room::create([
                    'room_type_id' => $rt->id,
                    'number' => $num,
                    'floor' => $floor,
                    'wing' => $floor >= 4 ? 'Skyline Wing' : 'Courtyard Wing',
                    'status' => $status,
                    'occupancy_status' => 'vacant',
                    'is_smoking' => false,
                    'features' => ['Connecting Door Available' => $idx % 2 === 0, 'Balcony' => $floor >= 2],
                ]);
            }
        }

        // 3. Rate Plans
        $barPlan = RatePlan::create([
            'code' => 'BAR',
            'name' => 'Flexible Best Available Rate',
            'description' => 'Complimentary cancellation up to 48 hours prior to arrival. Includes high-speed fibre and morning wellness access.',
            'type' => 'standard',
            'discount_percent' => 0,
            'multiplier' => 1.000,
            'min_nights' => 1,
            'is_refundable' => true,
            'cancellation_hours' => 48,
            'cancellation_fee_percent' => 50,
            'is_active' => true,
        ]);

        $stay5Plan = RatePlan::create([
            'code' => 'STAY5',
            'name' => 'Extended Sanctuary (5+ Nights)',
            'description' => 'Save 15% on stays of five nights or longer, with one complimentary airport transfer.',
            'type' => 'length_of_stay',
            'discount_percent' => 15,
            'multiplier' => 1.000,
            'min_nights' => 5,
            'is_refundable' => true,
            'cancellation_hours' => 72,
            'cancellation_fee_percent' => 30,
            'is_active' => true,
        ]);

        RatePlan::create([
            'code' => 'AURELIA15',
            'name' => 'Seasonal Atelier Privilege',
            'description' => '15% privilege using code AURELIA15 for direct reservations.',
            'type' => 'promo',
            'promo_code' => 'AURELIA15',
            'discount_percent' => 15,
            'multiplier' => 1.000,
            'min_nights' => 2,
            'valid_from' => now()->subDays(15)->toDateString(),
            'valid_to' => now()->addMonths(6)->toDateString(),
            'is_refundable' => true,
            'cancellation_hours' => 48,
            'cancellation_fee_percent' => 50,
            'is_active' => true,
        ]);

        RatePlan::create([
            'code' => 'CORP',
            'name' => 'Diplomatic & Corporate Ledger',
            'description' => 'Negotiated corporate rate with City Ledger billing eligibility.',
            'type' => 'corporate',
            'discount_percent' => 12,
            'multiplier' => 1.000,
            'min_nights' => 1,
            'is_refundable' => true,
            'cancellation_hours' => 24,
            'cancellation_fee_percent' => 25,
            'is_active' => true,
        ]);

        // 4. Guests & Loyalty
        $mainGuest = Guest::create([
            'user_id' => $users['guest']->id,
            'first_name' => 'Nadia',
            'last_name' => 'Vance',
            'email' => 'guest@maisonaurelia.com',
            'phone' => '+234 809 555 0190',
            'nationality' => 'Nigerian',
            'id_type' => 'passport',
            'id_number_encrypted' => 'A08941276',
            'vip_tier' => 'gold',
            'is_vip' => true,
            'corporate_account_name' => 'Vance Architecture Partners',
            'preferences' => ['pillow' => 'Firm Buckwheat', 'floor' => 'High Floor', 'dietary' => 'Pescatarian', 'newspaper' => 'Financial Times'],
            'duplicate_group_hash' => hash('sha256', 'guest@maisonaurelia.com|2348095550190'),
        ]);

        LoyaltyAccount::create([
            'guest_id' => $mainGuest->id,
            'membership_number' => 'AUR-MEM-00001',
            'tier' => 'obsidian',
            'points_balance' => 24500,
            'lifetime_points' => 28900,
            'last_activity_at' => now(),
        ]);

        $guestProfiles = [
            $mainGuest,
            Guest::create([
                'first_name' => 'Kofi',
                'last_name' => 'Mensah',
                'email' => 'kofi.mensah@accracapital.gh',
                'phone' => '+233 24 555 0144',
                'nationality' => 'Ghanaian',
                'vip_tier' => 'platinum',
                'is_vip' => true,
                'corporate_account_name' => 'Accra Sovereign Capital',
                'preferences' => ['pillow' => 'Goose Down', 'temperature' => '20C'],
                'duplicate_group_hash' => hash('sha256', 'kofi.mensah@accracapital.gh|233245550144'),
            ]),
            Guest::create([
                'first_name' => 'Claire',
                'last_name' => 'Beaumont',
                'email' => 'c.beaumont@atelierparis.fr',
                'phone' => '+33 6 42 55 01 99',
                'nationality' => 'French',
                'vip_tier' => 'silver',
                'is_vip' => false,
                'preferences' => ['dietary' => 'Gluten-Free', 'pillow' => 'Hypoallergenic'],
                'duplicate_group_hash' => hash('sha256', 'c.beaumont@atelierparis.fr|33642550199'),
            ]),
            Guest::create([
                'first_name' => 'Ibrahim',
                'last_name' => 'Danladi',
                'email' => 'idanladi@northernenergy.ng',
                'phone' => '+234 802 555 0188',
                'nationality' => 'Nigerian',
                'vip_tier' => 'gold',
                'is_vip' => true,
                'corporate_account_name' => 'Northern Energy Holdings',
                'preferences' => ['floor' => 'Penthouse / Quiet Wing'],
                'duplicate_group_hash' => hash('sha256', 'idanladi@northernenergy.ng|2348025550188'),
            ]),
            Guest::create([
                'first_name' => 'Elena',
                'last_name' => 'Rostova',
                'email' => 'elena.rostova@zurichart.ch',
                'phone' => '+41 79 555 0123',
                'nationality' => 'Swiss',
                'vip_tier' => 'standard',
                'is_vip' => false,
                'duplicate_group_hash' => hash('sha256', 'elena.rostova@zurichart.ch|41795550123'),
            ]),
        ];

        foreach (array_slice($guestProfiles, 1) as $idx => $gp) {
            LoyaltyAccount::create([
                'guest_id' => $gp->id,
                'membership_number' => 'AUR-MEM-0000'.($idx + 2),
                'tier' => $idx === 0 ? 'patron' : 'champagne',
                'points_balance' => 6400 + ($idx * 3200),
                'lifetime_points' => 8200 + ($idx * 4500),
                'last_activity_at' => now()->subDays($idx + 1),
            ]);
        }

        // 5. Outlets & Menu Items
        $veranda = Outlet::create([
            'slug' => 'veranda-dining-room',
            'name' => 'The Veranda Dining Room',
            'type' => 'restaurant',
            'description' => 'Wood-fired West African coastal provenance meeting classical French technique under a canopy of palms.',
            'location' => 'Ground Floor Courtyard',
            'opening_hours' => '06:30 – 23:00',
        ]);

        $amberBar = Outlet::create([
            'slug' => 'amber-cellar-bar',
            'name' => 'Amber Cellar & Bar',
            'type' => 'bar',
            'description' => 'Low-lit brass salon featuring vintage Armagnac, natural grower champagnes, and botanical zero-proof infusions.',
            'location' => 'Mezzanine Gallery',
            'opening_hours' => '16:00 – 01:30',
        ]);

        $inSuite = Outlet::create([
            'slug' => 'in-suite-dining',
            'name' => 'In-Suite Dining',
            'type' => 'room_service',
            'description' => 'Private white-linen service delivered quietly to your suite at any hour.',
            'location' => '24-Hour Suite Service',
            'opening_hours' => '24 Hours',
        ]);

        $spaOutlet = Outlet::create([
            'slug' => 'aurelia-botanical-spa',
            'name' => 'Aurelia Botanical Spa',
            'type' => 'spa',
            'description' => 'Limestone thermal suites, shea-neroli body rituals, and serene lap pool pavilions.',
            'location' => 'Garden Pavilion',
            'opening_hours' => '08:00 – 21:00',
        ]);

        $eventsOutlet = Outlet::create([
            'slug' => 'pavilion-ballroom',
            'name' => 'The Pavilion & Boardrooms',
            'type' => 'events',
            'description' => 'Sunlit architectural halls for private assemblies, salon dinners, and board summits.',
            'location' => 'East Wing',
            'opening_hours' => '07:00 – 23:30',
        ]);

        $menuDefinitions = [
            [$veranda->id, 'Starters', 'Charred Lagos Prawn Carpaccio', 'Calamansi emulsion, toasted sesame oil, pickled sea fennel', 32000, 18, ['gluten-free']],
            [$veranda->id, 'Starters', 'Roasted Heirloom Beetroot Tartare', 'Smoked goat curd, candied pecan, aged balsamic', 24000, 15, ['vegetarian', 'gluten-free']],
            [$veranda->id, 'Mains', 'Herb-Crusted Atlantic Sea Bass', 'Saffron cassava mousseline, blistered vine tomatoes, herb jus', 58000, 25, ['gluten-free']],
            [$veranda->id, 'Mains', 'Dry-Aged Ribeye au Poivre', 'Black Kampot peppercorn reduction, charred leek, bone marrow butter', 74000, 28, []],
            [$veranda->id, 'Desserts', 'Single-Origin Dark Chocolate Soufflé', 'Madagascar vanilla crème anglaise, roasted cacao nibs', 22000, 20, ['vegetarian']],
            [$amberBar->id, 'Cocktails', 'Bourdillon Negroni', 'Hibiscus-infused dry gin, aged vermouth, bitter aperitivo', 19500, 6, ['vegan']],
            [$amberBar->id, 'Cocktails', 'Ikoyi Golden Hour (Zero-Proof)', 'Cold-pressed pineapple, ginger shrub, saffron tonic', 14500, 5, ['vegan', 'non-alcoholic']],
            [$amberBar->id, 'Small Plates', 'Truffle Brioche & Aged Comté', 'Crisp toasted brioche, 24-month Comté shavings', 26000, 12, ['vegetarian']],
            [$inSuite->id, 'Breakfast', 'Artisanal Aurelia Morning Tray', 'Pastries, poached eggs, smoked salmon, seasonal fruit, single-estate coffee', 35000, 20, []],
            [$inSuite->id, 'All-Day', 'Wagyu Smash Burger & Pommes Frites', 'Aged cheddar, caramelized shallot, black garlic aioli', 42000, 22, []],
            [$inSuite->id, 'All-Day', 'Wild Mushroom & Truffle Risotto', 'Acquerello carnaroli rice, 36-month Parmigiano, thyme oil', 39000, 24, ['vegetarian', 'gluten-free']],
            [$inSuite->id, 'Nightcap', 'Chamomile, Honey & Warm Milk Service', 'Infused wildflower honey, stone-ground oat biscuit', 12000, 10, ['vegetarian']],
        ];

        $menuItems = [];
        foreach ($menuDefinitions as $idx => $m) {
            $menuItems[] = MenuItem::create([
                'outlet_id' => $m[0],
                'category' => $m[1],
                'name' => $m[2],
                'description' => $m[3],
                'price' => $m[4],
                'prep_time_minutes' => $m[5],
                'dietary_tags' => $m[6],
                'image_key' => 'menu_item_placeholder',
                'is_available' => true,
                'sort_order' => $idx + 1,
            ]);
        }

        // 6. Seed live realistic bookings, folios, cashless payments & receipts
        $folioService = app(FolioService::class);
        $paymentService = app(PaymentService::class);

        // Booking 1: In-House stay for Nadia Vance (guest@maisonaurelia.com) - Suite 301
        $b1 = Booking::create([
            'reference' => 'AUR-2026-0101',
            'guest_id' => $guestProfiles[0]->id,
            'rate_plan_id' => $barPlan->id,
            'source' => 'direct_web',
            'status' => 'checked_in',
            'check_in_date' => now()->subDays(1)->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'nights' => 3,
            'adults' => 2,
            'children' => 0,
            'special_requests' => 'High-floor botanical fragrance, quiet wing.',
            'digital_check_in_completed_at' => now()->subDays(2),
            'arrival_time' => '15:30',
            'checked_in_at' => now()->subDays(1)->setTime(15, 25),
            'digital_key_code' => 'AUR-8421',
            'extras' => [['key' => 'breakfast', 'label' => 'Artisanal Morning Breakfast', 'quantity' => 3, 'unit_price' => 35000, 'total' => 105000]],
            'currency' => 'NGN',
            'total_room_amount' => 1320000,
            'total_extras_amount' => 105000,
            'tax_amount' => 106875,
            'service_charge_amount' => 142500,
            'total_amount' => 1674375,
            'created_by_user_id' => $users['front_desk']->id,
        ]);
        BookingRoom::create([
            'booking_id' => $b1->id,
            'room_type_id' => $roomTypesBySlug['ikoyi-conservatory-suite']->id,
            'room_id' => $roomsByNumber['301']->id,
            'nightly_rate' => 440000,
            'guests_count' => 2,
            'status' => 'checked_in',
        ]);
        $roomsByNumber['301']->update(['occupancy_status' => 'occupied', 'status' => 'clean']);

        $f1 = Folio::create([
            'folio_number' => 'FOL-2026-0101',
            'booking_id' => $b1->id,
            'guest_id' => $guestProfiles[0]->id,
            'folio_type' => 'guest',
            'status' => 'open',
            'currency' => 'NGN',
        ]);
        $folioService->addCharge($f1, 'room_charge', 'Ikoyi Conservatory Suite (3 nights @ Flexible BAR)', 3, 440000, $users['front_desk'], $b1->id);
        $folioService->addCharge($f1, 'breakfast', 'Artisanal Morning Breakfast (3 nights)', 3, 35000, $users['front_desk'], $b1->id);
        $paymentService->initiatePayment($f1, [
            'method' => 'card_online',
            'gateway' => 'monnify',
            'amount' => 1000000,
            'idempotency_key' => 'SEED-PAY-0101',
            'complete_immediately' => true,
        ], $users['front_desk']);

        // Room service order for Nadia Vance
        $ord1 = Order::create([
            'order_number' => 'ORD-2026-0101',
            'outlet_id' => $inSuite->id,
            'booking_id' => $b1->id,
            'folio_id' => $f1->id,
            'room_id' => $roomsByNumber['301']->id,
            'guest_id' => $guestProfiles[0]->id,
            'order_type' => 'room_service',
            'status' => 'preparing',
            'charge_method' => 'room_folio',
            'subtotal' => 51000,
            'tax_amount' => 3825,
            'service_charge_amount' => 5100,
            'total_amount' => 59925,
            'notes' => 'Extra sparkling water, please.',
            'placed_by_user_id' => $users['guest']->id,
            'handled_by_user_id' => $users['restaurant']->id,
            'kitchen_started_at' => now()->subMinutes(8),
        ]);
        OrderItem::create(['order_id' => $ord1->id, 'menu_item_id' => $menuItems[10]->id, 'name' => $menuItems[10]->name, 'quantity' => 1, 'unit_price' => 39000, 'total_price' => 39000]);
        OrderItem::create(['order_id' => $ord1->id, 'menu_item_id' => $menuItems[11]->id, 'name' => $menuItems[11]->name, 'quantity' => 1, 'unit_price' => 12000, 'total_price' => 12000]);
        $folioService->addCharge($f1, 'room_service', "In-Suite Dining Order {$ord1->order_number}", 1, 51000, $users['restaurant'], $ord1->id);

        // Concierge chat messages for Nadia Vance
        ConciergeMessage::create(['booking_id' => $b1->id, 'sender_user_id' => $users['guest']->id, 'sender_role' => 'guest', 'body' => 'Could you arrange a quiet poolside cabana for 17:00 today?', 'read_at' => now()->subMinutes(15)]);
        ConciergeMessage::create(['booking_id' => $b1->id, 'sender_user_id' => $users['front_desk']->id, 'sender_role' => 'staff', 'body' => 'Certainly, Ms. Vance. Cabana 2 is reserved for you from 17:00 with chilled hibiscus infusion.', 'read_at' => null]);

        // Booking 2: In-house Penthouse (Kofi Mensah) - Suite 501
        $b2 = Booking::create([
            'reference' => 'AUR-2026-0102',
            'guest_id' => $guestProfiles[1]->id,
            'rate_plan_id' => $stay5Plan->id,
            'source' => 'corporate',
            'status' => 'checked_in',
            'check_in_date' => now()->subDays(2)->toDateString(),
            'check_out_date' => now()->addDays(3)->toDateString(),
            'nights' => 5,
            'adults' => 2,
            'children' => 0,
            'digital_check_in_completed_at' => now()->subDays(3),
            'checked_in_at' => now()->subDays(2)->setTime(14, 0),
            'digital_key_code' => 'AUR-5501',
            'currency' => 'NGN',
            'total_room_amount' => 4887500,
            'total_extras_amount' => 0,
            'tax_amount' => 366562.50,
            'service_charge_amount' => 488750,
            'total_amount' => 5742812.50,
            'created_by_user_id' => $users['front_desk']->id,
        ]);
        BookingRoom::create([
            'booking_id' => $b2->id,
            'room_type_id' => $roomTypesBySlug['aurelia-penthouse-residence']->id,
            'room_id' => $roomsByNumber['501']->id,
            'nightly_rate' => 977500,
            'guests_count' => 2,
            'status' => 'checked_in',
        ]);
        $roomsByNumber['501']->update(['occupancy_status' => 'occupied', 'status' => 'inspected']);
        $f2 = Folio::create([
            'folio_number' => 'FOL-2026-0102',
            'booking_id' => $b2->id,
            'guest_id' => $guestProfiles[1]->id,
            'folio_type' => 'corporate_city_ledger',
            'corporate_account' => 'Accra Sovereign Capital',
            'status' => 'open',
            'currency' => 'NGN',
        ]);
        $folioService->addCharge($f2, 'room_charge', 'Aurelia Penthouse Residence (5 nights @ Extended Sanctuary)', 5, 977500, $users['front_desk'], $b2->id);
        $paymentService->initiatePayment($f2, [
            'method' => 'card_pos',
            'amount' => 3000000,
            'idempotency_key' => 'SEED-PAY-0102',
            'pos_terminal_ref' => 'POS-884129',
        ], $users['front_desk']);

        // Booking 3: In-house checking out TODAY (Ibrahim Danladi - Room 201)
        $b3 = Booking::create([
            'reference' => 'AUR-2026-0103',
            'guest_id' => $guestProfiles[3]->id,
            'rate_plan_id' => $barPlan->id,
            'source' => 'front_desk_walkin',
            'status' => 'checked_in',
            'check_in_date' => now()->subDays(2)->toDateString(),
            'check_out_date' => now()->toDateString(),
            'nights' => 2,
            'adults' => 1,
            'children' => 0,
            'checked_in_at' => now()->subDays(2)->setTime(16, 15),
            'digital_key_code' => 'AUR-2201',
            'currency' => 'NGN',
            'total_room_amount' => 590000,
            'tax_amount' => 44250,
            'service_charge_amount' => 59000,
            'total_amount' => 693250,
            'created_by_user_id' => $users['front_desk']->id,
        ]);
        BookingRoom::create([
            'booking_id' => $b3->id,
            'room_type_id' => $roomTypesBySlug['lagoon-terrace']->id,
            'room_id' => $roomsByNumber['201']->id,
            'nightly_rate' => 295000,
            'guests_count' => 1,
            'status' => 'checked_in',
        ]);
        $roomsByNumber['201']->update(['occupancy_status' => 'occupied', 'status' => 'clean']);
        $f3 = Folio::create([
            'folio_number' => 'FOL-2026-0103',
            'booking_id' => $b3->id,
            'guest_id' => $guestProfiles[3]->id,
            'folio_type' => 'guest',
            'status' => 'open',
            'currency' => 'NGN',
        ]);
        $folioService->addCharge($f3, 'room_charge', 'Lagoon Terrace King (2 nights)', 2, 295000, $users['front_desk'], $b3->id);

        // Booking 4: Confirmed Arrival TODAY with Digital Check-In Completed (Claire Beaumont - Room 101)
        $b4 = Booking::create([
            'reference' => 'AUR-2026-0104',
            'guest_id' => $guestProfiles[2]->id,
            'rate_plan_id' => $barPlan->id,
            'source' => 'direct_web',
            'status' => 'confirmed',
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDays(3)->toDateString(),
            'nights' => 3,
            'adults' => 2,
            'children' => 0,
            'digital_check_in_completed_at' => now()->subHours(5),
            'arrival_time' => '14:30',
            'currency' => 'NGN',
            'total_room_amount' => 660000,
            'tax_amount' => 49500,
            'service_charge_amount' => 66000,
            'total_amount' => 775500,
            'created_by_user_id' => $users['front_desk']->id,
        ]);
        BookingRoom::create([
            'booking_id' => $b4->id,
            'room_type_id' => $roomTypesBySlug['courtyard-deluxe']->id,
            'room_id' => $roomsByNumber['101']->id,
            'nightly_rate' => 220000,
            'guests_count' => 2,
            'status' => 'assigned',
        ]);
        $roomsByNumber['101']->update(['occupancy_status' => 'reserved', 'status' => 'inspected']);
        $f4 = Folio::create([
            'folio_number' => 'FOL-2026-0104',
            'booking_id' => $b4->id,
            'guest_id' => $guestProfiles[2]->id,
            'folio_type' => 'guest',
            'status' => 'open',
            'currency' => 'NGN',
        ]);
        $folioService->addCharge($f4, 'room_charge', 'Courtyard Deluxe Room (3 nights)', 3, 220000, $users['front_desk'], $b4->id);
        $paymentService->initiatePayment($f4, [
            'method' => 'card_online',
            'gateway' => 'paystack',
            'amount' => 775500,
            'idempotency_key' => 'SEED-PAY-0104',
            'complete_immediately' => true,
        ], $users['front_desk']);

        // Booking 5: Upcoming stay for Nadia Vance + Pending Bank Transfer for Finance verification
        $b5 = Booking::create([
            'reference' => 'AUR-2026-0105',
            'guest_id' => $guestProfiles[0]->id,
            'rate_plan_id' => $barPlan->id,
            'source' => 'direct_web',
            'status' => 'pending_payment',
            'check_in_date' => now()->addDays(12)->toDateString(),
            'check_out_date' => now()->addDays(15)->toDateString(),
            'nights' => 3,
            'adults' => 2,
            'children' => 0,
            'currency' => 'NGN',
            'total_room_amount' => 1740000,
            'tax_amount' => 130500,
            'service_charge_amount' => 174000,
            'total_amount' => 2044500,
            'created_by_user_id' => $users['guest']->id,
        ]);
        BookingRoom::create([
            'booking_id' => $b5->id,
            'room_type_id' => $roomTypesBySlug['bourdillon-corner-suite']->id,
            'room_id' => $roomsByNumber['401']->id,
            'nightly_rate' => 580000,
            'guests_count' => 2,
            'status' => 'assigned',
        ]);
        $f5 = Folio::create([
            'folio_number' => 'FOL-2026-0105',
            'booking_id' => $b5->id,
            'guest_id' => $guestProfiles[0]->id,
            'folio_type' => 'guest',
            'status' => 'open',
            'currency' => 'NGN',
        ]);
        $folioService->addCharge($f5, 'room_charge', 'Bourdillon Corner Suite (3 nights)', 3, 580000, $users['guest'], $b5->id);
        $paymentService->initiatePayment($f5, [
            'method' => 'bank_transfer',
            'gateway' => 'monnify',
            'amount' => 2044500,
            'idempotency_key' => 'SEED-PAY-0105-VA',
        ], $users['guest']);

        // Booking 6: Checked-out past stay for Nadia Vance with Review & Receipt
        $b6 = Booking::create([
            'reference' => 'AUR-2026-0088',
            'guest_id' => $guestProfiles[0]->id,
            'rate_plan_id' => $barPlan->id,
            'source' => 'direct_web',
            'status' => 'checked_out',
            'check_in_date' => now()->subDays(22)->toDateString(),
            'check_out_date' => now()->subDays(19)->toDateString(),
            'nights' => 3,
            'adults' => 2,
            'children' => 0,
            'checked_in_at' => now()->subDays(22)->setTime(15, 0),
            'checked_out_at' => now()->subDays(19)->setTime(11, 30),
            'currency' => 'NGN',
            'total_room_amount' => 885000,
            'tax_amount' => 66375,
            'service_charge_amount' => 88500,
            'total_amount' => 1039875,
            'created_by_user_id' => $users['front_desk']->id,
        ]);
        BookingRoom::create([
            'booking_id' => $b6->id,
            'room_type_id' => $roomTypesBySlug['lagoon-terrace']->id,
            'room_id' => $roomsByNumber['202']->id,
            'nightly_rate' => 295000,
            'guests_count' => 2,
            'status' => 'checked_out',
        ]);
        $f6 = Folio::create([
            'folio_number' => 'FOL-2026-0088',
            'booking_id' => $b6->id,
            'guest_id' => $guestProfiles[0]->id,
            'folio_type' => 'guest',
            'status' => 'settled',
            'currency' => 'NGN',
        ]);
        $folioService->addCharge($f6, 'room_charge', 'Lagoon Terrace King (3 nights)', 3, 295000, $users['front_desk'], $b6->id);
        $pay6 = $paymentService->initiatePayment($f6, [
            'method' => 'card_online',
            'gateway' => 'flutterwave',
            'amount' => 1039875,
            'idempotency_key' => 'SEED-PAY-0088',
            'complete_immediately' => true,
        ], $users['front_desk']);
        $pay6['payment']->update(['paid_at' => now()->subDays(19)]);

        Review::create([
            'booking_id' => $b6->id,
            'guest_id' => $guestProfiles[0]->id,
            'overall_rating' => 5,
            'cleanliness_rating' => 5,
            'service_rating' => 5,
            'dining_rating' => 5,
            'comment' => 'Quiet courtyard morning light, attentive turndown without intrusion, and unforgettable sea bass at The Veranda.',
            'staff_response' => 'We look forward to welcoming you back to Suite 301, Ms. Vance.',
            'is_published' => true,
        ]);

        // Booking 7: Cancelled stay for Elena Rostova
        Booking::create([
            'reference' => 'AUR-2026-0094',
            'guest_id' => $guestProfiles[4]->id,
            'rate_plan_id' => $barPlan->id,
            'source' => 'booking_com',
            'external_reference' => 'BDC-9921401',
            'status' => 'cancelled',
            'check_in_date' => now()->subDays(5)->toDateString(),
            'check_out_date' => now()->subDays(3)->toDateString(),
            'nights' => 2,
            'adults' => 1,
            'children' => 0,
            'cancelled_at' => now()->subDays(6),
            'cancellation_fee' => 220000,
            'cancellation_reason' => 'Flight rescheduled within 24h window',
            'currency' => 'NGN',
            'total_room_amount' => 440000,
            'total_amount' => 440000,
        ]);

        // 7. Restaurant Dine-In Order
        $ord2 = Order::create([
            'order_number' => 'ORD-2026-0102',
            'outlet_id' => $veranda->id,
            'booking_id' => $b2->id,
            'folio_id' => $f2->id,
            'room_id' => $roomsByNumber['501']->id,
            'guest_id' => $guestProfiles[1]->id,
            'table_number' => 'T-04',
            'order_type' => 'dine_in',
            'status' => 'ready',
            'charge_method' => 'room_folio',
            'subtotal' => 90000,
            'tax_amount' => 6750,
            'service_charge_amount' => 9000,
            'total_amount' => 105750,
            'placed_by_user_id' => $users['restaurant']->id,
            'handled_by_user_id' => $users['restaurant']->id,
            'kitchen_started_at' => now()->subMinutes(22),
            'ready_at' => now()->subMinutes(2),
        ]);
        OrderItem::create(['order_id' => $ord2->id, 'menu_item_id' => $menuItems[0]->id, 'name' => $menuItems[0]->name, 'quantity' => 1, 'unit_price' => 32000, 'total_price' => 32000]);
        OrderItem::create(['order_id' => $ord2->id, 'menu_item_id' => $menuItems[2]->id, 'name' => $menuItems[2]->name, 'quantity' => 1, 'unit_price' => 58000, 'total_price' => 58000]);
        $folioService->addCharge($f2, 'restaurant', "The Veranda Dining Room Order {$ord2->order_number}", 1, 90000, $users['restaurant'], $ord2->id);

        // 8. Spa & Event Bookings
        ServicesBooking::create([
            'reference' => 'SRV-2026-0201',
            'outlet_id' => $spaOutlet->id,
            'booking_id' => $b1->id,
            'folio_id' => $f1->id,
            'guest_id' => $guestProfiles[0]->id,
            'service_name' => 'Shea & Neroli Deep Restorative Ritual (90 min)',
            'category' => 'spa',
            'therapist_or_resource' => 'Soraia Mendes',
            'scheduled_date' => now()->toDateString(),
            'start_time' => '16:00',
            'end_time' => '17:30',
            'participants' => 1,
            'status' => 'confirmed',
            'price' => 120000,
            'charge_method' => 'room_folio',
            'assigned_staff_id' => $users['housekeeping']->id,
        ]);

        ServicesBooking::create([
            'reference' => 'SRV-2026-0202',
            'outlet_id' => $eventsOutlet->id,
            'booking_id' => $b2->id,
            'folio_id' => $f2->id,
            'guest_id' => $guestProfiles[1]->id,
            'service_name' => 'Bourdillon Boardroom Executive Summit',
            'category' => 'meeting_room',
            'therapist_or_resource' => 'Boardroom I',
            'scheduled_date' => now()->addDays(1)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'participants' => 14,
            'status' => 'confirmed',
            'price' => 450000,
            'deposit_amount' => 225000,
            'charge_method' => 'room_folio',
        ]);

        // 9. Housekeeping Tasks
        HousekeepingTask::create([
            'room_id' => $roomsByNumber['104']->id,
            'task_type' => 'checkout_clean',
            'priority' => 'high',
            'status' => 'pending',
            'assigned_to_user_id' => $users['housekeeping']->id,
            'checklist' => [
                ['item' => 'Strip & replace Egyptian cotton linens', 'done' => false],
                ['item' => 'Sanitize limestone bath & brass fixtures', 'done' => false],
                ['item' => 'Replenish botanical amenities', 'done' => false],
            ],
            'due_at' => now()->addMinutes(40),
        ]);

        HousekeepingTask::create([
            'room_id' => $roomsByNumber['301']->id,
            'booking_id' => $b1->id,
            'task_type' => 'turndown',
            'priority' => 'normal',
            'status' => 'in_progress',
            'assigned_to_user_id' => $users['housekeeping']->id,
            'checklist' => [
                ['item' => 'Draw linen blackout drapery', 'done' => true],
                ['item' => 'Place lavender mist & bedside spring water', 'done' => false],
            ],
            'linen_notes' => 'Guest prefers firm buckwheat pillow on left side.',
            'started_at' => now()->subMinutes(10),
            'due_at' => now()->addMinutes(20),
        ]);

        HousekeepingTask::create([
            'room_id' => $roomsByNumber['101']->id,
            'booking_id' => $b4->id,
            'task_type' => 'inspection',
            'priority' => 'high',
            'status' => 'inspected',
            'assigned_to_user_id' => $users['housekeeping']->id,
            'inspected_by_user_id' => $users['manager']->id,
            'checklist' => [
                ['item' => 'Pre-arrival VIP botanical arrangement', 'done' => true],
                ['item' => 'Thermostat calibrated to 21C', 'done' => true],
            ],
            'completed_at' => now()->subHours(2),
            'inspected_at' => now()->subHour(),
        ]);

        // 10. Maintenance Tickets
        MaintenanceTicket::create([
            'ticket_number' => 'MNT-2026-0041',
            'room_id' => $roomsByNumber['204']->id,
            'location_label' => 'Room 204 — Lagoon Terrace',
            'reported_by_user_id' => $users['housekeeping']->id,
            'assigned_to_user_id' => $users['maintenance']->id,
            'title' => 'Chilled water HVAC actuator calibration fault',
            'description' => 'Thermostat damper unresponsive above 23C; acoustic rattle in ceiling plenum.',
            'category' => 'hvac',
            'priority' => 'critical',
            'status' => 'in_progress',
            'blocks_room' => true,
            'sla_due_at' => now()->addHours(2),
        ]);

        MaintenanceTicket::create([
            'ticket_number' => 'MNT-2026-0042',
            'room_id' => $roomsByNumber['301']->id,
            'location_label' => 'Suite 301 — Reading Alcove',
            'reported_by_user_id' => $users['guest']->id,
            'assigned_to_user_id' => $users['maintenance']->id,
            'title' => 'Brass floor lamp dimmer flickers at low setting',
            'description' => 'Warm LED driver hums gently below 20% brightness.',
            'category' => 'electrical',
            'priority' => 'medium',
            'status' => 'assigned',
            'blocks_room' => false,
            'sla_due_at' => now()->addHours(6),
        ]);

        // 11. Inventory & Purchase Orders
        $inv1 = InventoryItem::create([
            'sku' => 'INV-LIN-600TC',
            'name' => '600TC Egyptian Cotton King Sheet Set',
            'category' => 'linen',
            'unit' => 'sets',
            'current_stock' => 14,
            'reorder_level' => 20,
            'unit_cost' => 68000,
            'department' => 'Housekeeping',
            'supplier_name' => 'Frette Hospitality Atelier',
            'supplier_email' => 'orders@frette-atelier.example',
            'last_restocked_at' => now()->subDays(18),
        ]);

        InventoryItem::create([
            'sku' => 'INV-SPA-NEROLI',
            'name' => 'Cold-Pressed Shea & Neroli Massage Elixir (1L)',
            'category' => 'spa',
            'unit' => 'bottles',
            'current_stock' => 18,
            'reorder_level' => 8,
            'unit_cost' => 34000,
            'department' => 'Spa',
            'supplier_name' => 'Lagos Botanical Apothecary',
            'supplier_email' => 'supply@botanical.example',
            'last_restocked_at' => now()->subDays(5),
        ]);

        InventoryItem::create([
            'sku' => 'INV-FB-CHAMP',
            'name' => 'Grower Brut Champagne 750ml',
            'category' => 'f_and_b',
            'unit' => 'bottles',
            'current_stock' => 9,
            'reorder_level' => 12,
            'unit_cost' => 85000,
            'department' => 'Culinary & Dining',
            'supplier_name' => 'Coteaux Cellars Import',
            'supplier_email' => 'cellar@coteaux.example',
            'last_restocked_at' => now()->subDays(10),
        ]);

        PurchaseOrder::create([
            'po_number' => 'PO-2026-0019',
            'supplier_name' => 'Frette Hospitality Atelier',
            'supplier_email' => 'orders@frette-atelier.example',
            'department' => 'Housekeeping',
            'status' => 'submitted',
            'items' => [
                ['inventory_item_id' => $inv1->id, 'name' => $inv1->name, 'quantity' => 25, 'unit_cost' => 68000],
            ],
            'total_amount' => 1700000,
            'requested_by_user_id' => $users['housekeeping']->id,
            'expected_date' => now()->addDays(4)->toDateString(),
        ]);

        // 11b. Seed Suppliers
        foreach ([
            ['Frette Hospitality Atelier', 'linen', 'Chiara Bellini', 'orders@frette-atelier.example', '+234 800 111 0401', 'Net 30 Cashless Bank Transfer'],
            ['Lagos Botanical Apothecary', 'spa', 'Adaobi Osei', 'supply@botanical.example', '+234 800 111 0402', 'Net 15 Cashless Bank Transfer'],
            ['Coteaux Cellars Import', 'f_and_b', 'Henri Laurent', 'cellar@coteaux.example', '+234 800 111 0403', 'Net 30 Cashless Bank Transfer'],
            ['IK Engineering Spares', 'maintenance', 'Dapo Balogun', 'parts@ikspares.example', '+234 800 111 0404', 'Net 15 Cashless Bank Transfer'],
        ] as [$sName, $sCat, $sContact, $sEmail, $sPhone, $sTerms]) {
            Supplier::create([
                'name' => $sName,
                'category' => $sCat,
                'contact_name' => $sContact,
                'email' => $sEmail,
                'phone' => $sPhone,
                'payment_terms' => $sTerms,
                'is_active' => true,
            ]);
        }

        // 12. Staff Shifts
        foreach (['front_desk', 'housekeeping', 'restaurant', 'maintenance'] as $idx => $roleKey) {
            StaffShift::create([
                'user_id' => $users[$roleKey]->id,
                'department' => $users[$roleKey]->department,
                'shift_date' => now()->toDateString(),
                'start_time' => '07:00',
                'end_time' => '15:30',
                'status' => 'checked_in',
                'attendance_in_at' => now()->setTime(6, 55),
                'handover_notes' => 'VIP Suite 301 requested 17:00 cabana; Room 204 HVAC awaiting actuator.',
                'performance_score' => 94 + ($idx % 5),
                'target_notes' => 'Maintain <12 min guest request response SLA',
            ]);
        }

        // 13. Night Audit history
        NightAudit::create([
            'audit_date' => now()->subDay()->toDateString(),
            'closed_by_user_id' => $users['accountant']->id,
            'rooms_occupied' => 14,
            'occupancy_rate' => 60.87,
            'adr' => 412500,
            'revpar' => 251087,
            'room_revenue' => 5775000,
            'fnb_revenue' => 940000,
            'spa_revenue' => 360000,
            'gateway_settled_total' => 4200000,
            'pos_settled_total' => 1850000,
            'transfer_settled_total' => 1025000,
            'recorded_payments_total' => 7075000,
            'variance_amount' => 0,
            'status' => 'balanced',
            'summary' => ['total_sellable_rooms' => 23, 'total_revenue' => 7075000],
            'closed_at' => now()->subDay()->setTime(23, 55),
        ]);

        // 14. Settings
        $settings = [
            ['hotel.name', 'general', ['value' => config('hotel.property.name', 'Maison Aurelia')], true],
            ['hotel.tagline', 'general', ['value' => config('hotel.property.tagline', 'Quiet Luxury on Bourdillon Crescent')], true],
            ['hotel.address', 'general', ['value' => config('hotel.property.address', '14 Bourdillon Crescent, Ikoyi, Lagos')], true],
            ['hotel.contact_phone', 'general', ['value' => config('hotel.property.phone', '+234 800 287 3542')], true],
            ['hotel.contact_email', 'general', ['value' => config('hotel.property.email', 'concierge@maisonaurelia.com')], true],
            ['hotel.currency', 'finance', ['value' => 'NGN', 'supported' => ['NGN', 'USD', 'EUR', 'GBP']], true],
            ['hotel.fx_rates', 'finance', ['NGN' => 1, 'USD' => 1580, 'EUR' => 1710, 'GBP' => 2010], true],
            ['hotel.tax_rate', 'finance', ['value' => 7.5], true],
            ['hotel.service_charge_rate', 'finance', ['value' => 10.0], true],
            ['hotel.cashless_only', 'finance', ['value' => true], true],
            ['hotel.default_gateway', 'payments', ['value' => 'monnify', 'enabled' => ['monnify', 'paystack', 'flutterwave']], false],
            ['hotel.integration_keys', 'integrations', ['default_gateway' => 'monnify', 'sms_driver' => 'log', 'termii_sender_id' => 'Aurelia', 'channel_manager_property_id' => 'AUR-IKOYI-01'], false],
            ['hotel.session_timeout_minutes', 'security', ['value' => 30], false],
            ['hotel.channel_managers', 'integrations', ['booking_com' => 'mock_connected', 'expedia' => 'mock_connected'], false],
        ];

        foreach ($settings as [$key, $group, $val, $isPublic]) {
            Setting::create([
                'key' => $key,
                'group' => $group,
                'value' => $val,
                'is_public' => $isPublic,
                'updated_by_user_id' => $users['admin']->id,
            ]);
        }

        // 15. Initial Notifications & Audit Log
        app(NotificationService::class)->send(
            $users['guest'],
            'welcome',
            'Your Suite 301 Concierge Is Ready',
            'Welcome to Maison Aurelia, Ms. Vance. View your digital key, folio, and curated dining menu anytime.',
            "/guest/stays/{$b1->uuid}"
        );

        app(AuditService::class)->record(
            'create',
            $b1,
            null,
            ['seeded' => true, 'reference' => $b1->reference],
            'Initial hotel portfolio seeded',
            $users['admin']->id
        );
    }
}
