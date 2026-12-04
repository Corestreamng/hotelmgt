<?php

namespace Database\Seeders;

use App\Domain\Billing\Models\CompetitorRate;
use App\Domain\Billing\Models\DepartmentBudget;
use App\Domain\Billing\Models\Folio;
use App\Domain\Billing\Models\NightAudit;
use App\Domain\Billing\Services\FolioService;
use App\Domain\Billing\Services\PaymentService;
use App\Domain\Cms\Models\CmsBlock;
use App\Domain\Cms\Models\CmsCollection;
use App\Domain\Cms\Models\CmsMediaAsset;
use App\Domain\Dining\Models\MenuItem;
use App\Domain\Dining\Models\Order;
use App\Domain\Dining\Models\OrderItem;
use App\Domain\Dining\Models\Outlet;
use App\Domain\Dining\Models\ServicesBooking;
use App\Domain\Housekeeping\Models\EnergyReading;
use App\Domain\Housekeeping\Models\EngineeringAsset;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\InventoryItem;
use App\Domain\Housekeeping\Models\LostAndFoundItem;
use App\Domain\Housekeeping\Models\MaintenanceTicket;
use App\Domain\Housekeeping\Models\PurchaseOrder;
use App\Domain\Housekeeping\Models\Supplier;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\BookingRoom;
use App\Domain\Reservations\Models\ConciergeMessage;
use App\Domain\Reservations\Models\ConciergeService;
use App\Domain\Reservations\Models\GroupBlock;
use App\Domain\Reservations\Models\Guest;
use App\Domain\Reservations\Models\LoyaltyAccount;
use App\Domain\Reservations\Models\RatePlan;
use App\Domain\Reservations\Models\Review;
use App\Domain\Reservations\Models\Room;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Reservations\Models\WaitlistEntry;
use App\Domain\Shared\Services\AuditService;
use App\Domain\Shared\Services\NotificationService;
use App\Domain\Staff\Models\Property;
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

        $mainGuest->update([
            'allergies' => ['Shellfish'],
            'anniversary_date' => '2021-09-14',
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
                'allergies' => ['Tree Nuts'],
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
                'allergies' => ['Gluten', 'Sesame'],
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
                'incognito' => true,
                'corporate_account_name' => 'Northern Energy Holdings',
                'preferences' => ['floor' => 'Penthouse / Quiet Wing'],
                'allergies' => ['Dairy'],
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
        $menuImageKeys = [
            'restaurant_1', 'restaurant_2', 'restaurant_1', 'restaurant_3', 'restaurant_2',
            'bar_1', 'bar_2', 'bar_1',
            'restaurant_4', 'restaurant_3', 'restaurant_1', 'bar_2',
        ];
        foreach ($menuDefinitions as $idx => $m) {
            $menuItems[] = MenuItem::create([
                'outlet_id' => $m[0],
                'category' => $m[1],
                'name' => $m[2],
                'description' => $m[3],
                'price' => $m[4],
                'prep_time_minutes' => $m[5],
                'dietary_tags' => $m[6],
                'image_key' => $menuImageKeys[$idx] ?? 'restaurant_1',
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
            'wakeup_call_at' => '07:00',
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
            'setup_style' => 'Boardroom Hollow-Square (14 Pax)',
            'av_requirements' => '85-inch 4K Telepresence, Dual Shure Wireless Mics, Fibre Dedicated VLAN',
            'catering_menu' => 'Artisanal Morning Pastries, Three-Course Working Veranda Lunch, Single-Estate Coffee Break',
            'status' => 'confirmed',
            'price' => 450000,
            'deposit_amount' => 225000,
            'charge_method' => 'room_folio',
            'beo_notes' => 'BEO #2026-0202: NDA-protected summit. Security clearance list verified at concierge.',
        ]);

        ServicesBooking::create([
            'reference' => 'SRV-2026-0203',
            'outlet_id' => $eventsOutlet->id,
            'guest_id' => $guestProfiles[0]->id,
            'service_name' => 'Ikoyi Collectors Gala Reception',
            'category' => 'event',
            'therapist_or_resource' => 'The Pavilion Ballroom',
            'scheduled_date' => now()->addDays(6)->toDateString(),
            'start_time' => '18:30',
            'end_time' => '23:00',
            'participants' => 80,
            'setup_style' => 'Rounds of 8 with Courtyard Stage',
            'av_requirements' => 'Ambient Pin-Spot Art Lighting, Acoustic Harp Quartet Rig, Warm Wash PA',
            'catering_menu' => 'Passed Coastal Canapes, 4-Course Plated Tasting Dinner & Grower Champagne Service',
            'status' => 'confirmed',
            'price' => 4200000,
            'deposit_amount' => 2100000,
            'charge_method' => 'bank_transfer',
            'beo_notes' => 'Dietary matrix: 6 gluten-free, 2 shellfish-free. Florals arriving at 13:00 via East Service Lift.',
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
            'supplier_email' => 'orders@frettehospitality.ng',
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
            'supplier_email' => 'supply@lagosbotanical.ng',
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
            'supplier_email' => 'allocations@coteauxcellars.com',
            'last_restocked_at' => now()->subDays(10),
        ]);

        PurchaseOrder::create([
            'po_number' => 'PO-2026-0019',
            'supplier_name' => 'Frette Hospitality Atelier',
            'supplier_email' => 'orders@frettehospitality.ng',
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
            ['Frette Hospitality Atelier', 'linen', 'Chiara Bellini', 'orders@frettehospitality.ng', '+234 800 111 0401', 'Net 30 Cashless Bank Transfer'],
            ['Lagos Botanical Apothecary', 'spa', 'Adaobi Osei', 'supply@lagosbotanical.ng', '+234 800 111 0402', 'Net 15 Cashless Bank Transfer'],
            ['Coteaux Cellars Import', 'f_and_b', 'Henri Laurent', 'allocations@coteauxcellars.com', '+234 800 111 0403', 'Net 30 Cashless Bank Transfer'],
            ['IK Engineering Spares', 'maintenance', 'Dapo Balogun', 'service@ikengineering.ng', '+234 800 111 0404', 'Net 15 Cashless Bank Transfer'],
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
            ['hotel.channel_managers', 'integrations', ['booking_com' => ['status' => 'connected', 'mode' => 'sandbox_ari'], 'expedia' => ['status' => 'connected', 'mode' => 'sandbox_ari']], false],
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

        // 14b. Future Confirmed Pickup Stays for 14-Day Forecast & Yield Matrix
        $futureBookingsSpec = [
            ['AUR-2026-0106', $guestProfiles[1], $barPlan, 'corporate', '102', 'courtyard-deluxe', 220000, 1, 5, 'SEED-PAY-0106'],
            ['AUR-2026-0107', $guestProfiles[2], $barPlan, 'direct_web', '203', 'lagoon-terrace', 295000, 3, 7, 'SEED-PAY-0107'],
            ['AUR-2026-0108', $guestProfiles[4], $stay5Plan, 'direct_web', '302', 'ikoyi-conservatory-suite', 374000, 4, 9, 'SEED-PAY-0108'],
        ];
        foreach ($futureBookingsSpec as $idx => [$ref, $gp, $plan, $src, $roomNum, $slug, $rate, $inOffset, $outOffset, $idemKey]) {
            $nights = $outOffset - $inOffset;
            $roomSub = $rate * $nights;
            $tax = round($roomSub * 0.075, 2);
            $sc = round($roomSub * 0.10, 2);
            $total = $roomSub + $tax + $sc;
            $fb = Booking::create([
                'reference' => $ref,
                'guest_id' => $gp->id,
                'rate_plan_id' => $plan->id,
                'source' => $src,
                'status' => 'confirmed',
                'check_in_date' => now()->addDays($inOffset)->toDateString(),
                'check_out_date' => now()->addDays($outOffset)->toDateString(),
                'nights' => $nights,
                'adults' => 2,
                'children' => 0,
                'currency' => 'NGN',
                'total_room_amount' => $roomSub,
                'tax_amount' => $tax,
                'service_charge_amount' => $sc,
                'total_amount' => $total,
                'created_by_user_id' => $users['front_desk']->id,
            ]);
            BookingRoom::create([
                'booking_id' => $fb->id,
                'room_type_id' => $roomTypesBySlug[$slug]->id,
                'room_id' => $roomsByNumber[$roomNum]->id,
                'nightly_rate' => $rate,
                'guests_count' => 2,
                'status' => 'assigned',
            ]);
            $ff = Folio::create([
                'folio_number' => 'FOL-2026-010'.(6 + $idx),
                'booking_id' => $fb->id,
                'guest_id' => $gp->id,
                'folio_type' => 'guest',
                'status' => 'open',
                'currency' => 'NGN',
            ]);
            $folioService->addCharge($ff, 'room_charge', "{$roomTypesBySlug[$slug]->name} ({$nights} nights)", $nights, $rate, $users['front_desk'], $fb->id);
            $dep = $paymentService->initiatePayment($ff, [
                'method' => 'card_online',
                'gateway' => 'monnify',
                'amount' => round($total * 0.5, 2),
                'idempotency_key' => $idemKey,
                'complete_immediately' => true,
            ], $users['front_desk']);
            $dep['payment']->update(['paid_at' => now()->subDays(2 + $idx)]);
        }

        // 14c. Corporate & Diplomatic Group Blocks
        $gb1 = GroupBlock::create([
            'block_code' => 'GRP-ZENITH-EXEC',
            'name' => 'Zenith West Africa Board Retreat',
            'organization_name' => 'Accra Sovereign Capital',
            'contact_email' => 'secretariat@accracapital.gh',
            'contact_phone' => '+233 30 255 0190',
            'room_type_id' => $roomTypesBySlug['courtyard-deluxe']->id,
            'rooms_allocated' => 5,
            'rooms_picked_up' => 2,
            'agreed_nightly_rate' => 198000,
            'check_in_date' => now()->addDays(5)->toDateString(),
            'check_out_date' => now()->addDays(8)->toDateString(),
            'cutoff_date' => now()->addDays(2)->toDateString(),
            'billing_instruction' => 'master_room_only',
            'status' => 'definite',
            'notes' => 'Master city ledger covers room + tax; incidentals settled individually via card at departure.',
        ]);

        GroupBlock::create([
            'block_code' => 'GRP-UNGA-26',
            'name' => 'ECOWAS Trade Envoys Delegation',
            'organization_name' => 'West African Economic Commission',
            'contact_email' => 'protocol@ecowas-envoys.org',
            'contact_phone' => '+234 809 440 2100',
            'room_type_id' => $roomTypesBySlug['lagoon-terrace']->id,
            'rooms_allocated' => 4,
            'rooms_picked_up' => 1,
            'agreed_nightly_rate' => 265000,
            'check_in_date' => now()->addDays(10)->toDateString(),
            'check_out_date' => now()->addDays(14)->toDateString(),
            'cutoff_date' => now()->addDays(6)->toDateString(),
            'billing_instruction' => 'master_all',
            'status' => 'definite',
            'notes' => 'Diplomatic security advance team arriving 24h prior. Pavilion Boardroom II held on standby.',
        ]);

        GroupBlock::create([
            'block_code' => 'GRP-LAGOS-ART',
            'name' => 'Ikoyi Autumn Curators Patron Circle',
            'organization_name' => 'Atelier Beaux-Arts Paris',
            'contact_email' => 'patrons@atelierparis.fr',
            'contact_phone' => '+33 1 42 68 55 00',
            'room_type_id' => $roomTypesBySlug['ikoyi-conservatory-suite']->id,
            'rooms_allocated' => 3,
            'rooms_picked_up' => 0,
            'agreed_nightly_rate' => 395000,
            'check_in_date' => now()->addDays(18)->toDateString(),
            'check_out_date' => now()->addDays(22)->toDateString(),
            'cutoff_date' => now()->addDays(12)->toDateString(),
            'billing_instruction' => 'individual_pay',
            'status' => 'tentative',
            'notes' => 'Guaranteed welcome champagne amenity and private museum transfer.',
        ]);

        // 14d. Concierge Chauffeur Fleet, Bell Desk & Valet Logistics
        ConciergeService::create([
            'ticket_number' => 'CON-2026-0301',
            'booking_id' => $b4->id,
            'guest_id' => $guestProfiles[2]->id,
            'service_type' => 'airport_transfer',
            'flight_number' => 'AF 148 (CDG-LOS)',
            'vehicle_assigned' => 'Mercedes-Maybach S580 (Plate: AUR-01)',
            'driver_name' => 'Tunde Bakare',
            'luggage_count' => 3,
            'tag_numbers' => 'TAG-411, TAG-412, TAG-413',
            'scheduled_at' => now()->setTime(13, 15),
            'pickup_location' => 'Murtala Muhammed Intl (LOS VIP Wing)',
            'dropoff_location' => 'Maison Aurelia Portico',
            'status' => 'dispatched',
            'fee_amount' => 145000,
            'notes' => 'Cold hibiscus towels and gluten-free financiers stocked in cabin.',
            'assigned_user_id' => $users['front_desk']->id,
        ]);

        ConciergeService::create([
            'ticket_number' => 'CON-2026-0302',
            'booking_id' => $b1->id,
            'guest_id' => $guestProfiles[0]->id,
            'service_type' => 'luggage_storage',
            'luggage_count' => 2,
            'tag_numbers' => 'VAULT-B04, VAULT-B05',
            'scheduled_at' => now()->addHours(2),
            'pickup_location' => 'Suite 301',
            'dropoff_location' => 'Bell Desk Climate Vault',
            'status' => 'stored',
            'fee_amount' => 0,
            'notes' => 'Two Rimowa garment trunks held prior to evening yacht charter.',
            'assigned_user_id' => $users['front_desk']->id,
        ]);

        ConciergeService::create([
            'ticket_number' => 'CON-2026-0303',
            'booking_id' => $b2->id,
            'guest_id' => $guestProfiles[1]->id,
            'service_type' => 'chauffeur_charter',
            'vehicle_assigned' => 'Mercedes-Benz V-Class Executive (Plate: AUR-03)',
            'driver_name' => 'Femi Adeola',
            'scheduled_at' => now()->addDays(1)->setTime(8, 30),
            'pickup_location' => 'Maison Aurelia Portico',
            'dropoff_location' => 'Victoria Island Financial District',
            'status' => 'scheduled',
            'fee_amount' => 210000,
            'notes' => '4-hour standby charter between morning board meetings.',
            'assigned_user_id' => $users['front_desk']->id,
        ]);

        ConciergeService::create([
            'ticket_number' => 'CON-2026-0304',
            'booking_id' => $b3->id,
            'guest_id' => $guestProfiles[3]->id,
            'service_type' => 'valet_parking',
            'vehicle_assigned' => 'Range Rover Autobiography (Lagos LA-884-IKJ)',
            'driver_name' => 'Musa Ibrahim',
            'scheduled_at' => now()->setTime(11, 45),
            'pickup_location' => 'Portico Driveway',
            'dropoff_location' => 'Underground Valet Bay V-02',
            'status' => 'in_progress',
            'fee_amount' => 0,
            'notes' => 'Guest departs today at 12:00; bring vehicle forward upon checkout.',
            'assigned_user_id' => $users['front_desk']->id,
        ]);

        // 14e. Lost & Found Vault Registry
        LostAndFoundItem::create([
            'item_code' => 'LF-2026-0014',
            'room_id' => $roomsByNumber['202']->id,
            'guest_id' => $guestProfiles[0]->id,
            'description' => 'Montblanc Meisterstuck Rose Gold Fountain Pen in Leather Sleeve',
            'location_found' => 'Room 202 Writing Desk Drawer',
            'found_by_user_id' => $users['housekeeping']->id,
            'found_at' => now()->subDays(18),
            'storage_location' => 'Executive Housekeeping Vault B2 — Drawer 4',
            'status' => 'logged',
            'notes' => 'Matched to past guest Ms. Nadia Vance; hold for next arrival collection in Suite 301.',
        ]);

        LostAndFoundItem::create([
            'item_code' => 'LF-2026-0015',
            'room_id' => $roomsByNumber['104']->id,
            'description' => 'Ivory Cashmere Travel Wrap & Tortoiseshell Sunglasses Case',
            'location_found' => 'Poolside Cabana 3',
            'found_by_user_id' => $users['housekeeping']->id,
            'found_at' => now()->subHours(6),
            'storage_location' => 'Executive Housekeeping Vault B2 — Shelf 1',
            'status' => 'logged',
            'notes' => 'Steamed, bagged, and catalogued for guest inquiry.',
        ]);

        // 14f. Engineering Plant & Preventive Maintenance Asset Registry
        $engineeringAssets = [
            ['AST-HVAC-01', 'York Centrifugal Magnetic-Bearing Chiller #1', 'hvac', 'Central Mechanical Plant (B1)', 'Johnson Controls / York', 'YK-44920-NG', 'operational', now()->subDays(22), now()->addDays(38), 'Supply 6.8C / Return 12.1C / 68% Load'],
            ['AST-ELV-01', 'Otis Gen2 Destination Control Lift A', 'elevator', 'Main Atrium Core', 'Otis Elevator Co.', 'OT-99210-IK', 'operational', now()->subDays(14), now()->addDays(16), '0.02g vibration / 1,420 cycles/wk'],
            ['AST-GEN-01', 'Caterpillar C18 550kVA Acoustic Standby Generator', 'power_gen', 'Acoustic Power Bunker East', 'Caterpillar', 'CAT-C18-7781', 'operational', now()->subDays(10), now()->addDays(20), 'Fuel 94% / Battery 27.6V / Auto-ATS Ready'],
            ['AST-WTP-01', 'Pentair Ultra-Filtration & UV Potable Water Plant', 'water_plant', 'North Utility Vault', 'Pentair Commercial', 'PT-RO-5512', 'attention_required', now()->subDays(40), now()->addDays(2), 'TDS 42 ppm / Membrane dP 1.4 bar (Backwash Due)'],
            ['AST-SPA-01', 'Calorex Thermal Pool & Hammam Heat Pump', 'pool_spa', 'Botanical Spa Plantroom', 'Calorex UK', 'CX-3310-SPA', 'operational', now()->subDays(7), now()->addDays(23), 'Pool 37.5C / pH 7.3 / Free Cl 1.8 ppm'],
            ['AST-FLS-01', 'Honeywell Notifier Addressable Fire & Life Safety Panel', 'life_safety', '24/7 Security Command', 'Honeywell', 'HW-NFS2-3030', 'operational', now()->subDays(12), now()->addDays(18), '418 Loops Normal / 0 Faults / Battery Backup 100%'],
        ];
        foreach ($engineeringAssets as [$code, $name, $cat, $loc, $mfg, $serial, $st, $lastSvc, $nextSvc, $reading]) {
            EngineeringAsset::create([
                'asset_code' => $code,
                'name' => $name,
                'category' => $cat,
                'location' => $loc,
                'manufacturer' => $mfg,
                'serial_number' => $serial,
                'status' => $st,
                'last_serviced_at' => $lastSvc->toDateString(),
                'next_service_due_at' => $nextSvc->toDateString(),
                'reading_metric' => $reading,
            ]);
        }

        // 14g. Multi-Property Portfolio & Waitlist / Competitor Rates / Budgets / Sustainability
        $flagship = Property::create([
            'code' => 'AUR-IKOYI-01',
            'name' => 'Maison Aurelia Ikoyi (Flagship)',
            'city' => 'Ikoyi, Lagos',
            'country' => 'Nigeria',
            'currency' => 'NGN',
            'rooms_count' => 23,
            'status' => 'active',
            'is_flagship' => true,
            'address' => '14 Bourdillon Crescent, Ikoyi, Lagos',
            'phone' => '+234 800 287 3542',
        ]);
        Property::create([
            'code' => 'AUR-VI-02',
            'name' => 'Maison Aurelia Victoria Island Suites',
            'city' => 'Victoria Island, Lagos',
            'country' => 'Nigeria',
            'currency' => 'NGN',
            'rooms_count' => 18,
            'status' => 'active',
            'is_flagship' => false,
            'address' => '22 Walter Carrington Crescent, Victoria Island, Lagos',
            'phone' => '+234 800 287 3590',
        ]);
        Property::create([
            'code' => 'AUR-ABJ-03',
            'name' => 'Aurelia Diplomatic Residences Abuja',
            'city' => 'Maitama, Abuja',
            'country' => 'Nigeria',
            'currency' => 'NGN',
            'rooms_count' => 16,
            'status' => 'pre_opening',
            'is_flagship' => false,
            'address' => '7 Gana Street, Maitama, Abuja',
            'phone' => '+234 800 287 3600',
        ]);

        Room::query()->update(['property_id' => $flagship->id]);
        Booking::query()->update(['property_id' => $flagship->id]);

        WaitlistEntry::create([
            'room_type_id' => $roomTypesBySlug['aurelia-penthouse-residence']->id,
            'guest_name' => 'Dr. Ngozi Okonjo-Guest',
            'guest_email' => 'office@abujacouncil.ng',
            'guest_phone' => '+234 809 882 1100',
            'check_in_date' => now()->addDays(2)->toDateString(),
            'check_out_date' => now()->addDays(5)->toDateString(),
            'adults' => 2,
            'notes' => 'Priority Patron waitlist if Suite 501 departs early or cancellation opens.',
            'status' => 'waiting',
            'created_by_user_id' => $users['front_desk']->id,
        ]);
        WaitlistEntry::create([
            'room_type_id' => $roomTypesBySlug['bourdillon-corner-suite']->id,
            'guest_name' => 'Henriette De Vries',
            'guest_email' => 'h.devries@genevawealth.ch',
            'guest_phone' => '+41 79 331 9910',
            'check_in_date' => now()->addDays(11)->toDateString(),
            'check_out_date' => now()->addDays(14)->toDateString(),
            'adults' => 2,
            'notes' => 'Connecting wing preferred; flexible on upgrade to Penthouse.',
            'status' => 'notified',
            'created_by_user_id' => $users['front_desk']->id,
        ]);

        foreach ([
            ['The Wheatbaker Ikoyi', 'Luxury King Room', 220000, 205000, 'OTA Rate Shopper'],
            ['The George Lagos', 'Executive Suite', 440000, 415000, 'OTA Rate Shopper'],
            ['Lagos Continental Ikoyi', 'Presidential Wing', 1150000, 1080000, 'Direct Property Monitor'],
            ['Ikoyi Courtyard Villa', 'Terrace Lagoon King', 295000, 310000, 'OTA Rate Shopper'],
        ] as [$compName, $catLabel, $ourRate, $compRate, $src]) {
            CompetitorRate::create([
                'competitor_name' => $compName,
                'room_category_label' => $catLabel,
                'observed_date' => now()->toDateString(),
                'our_rate' => $ourRate,
                'competitor_rate' => $compRate,
                'source' => $src,
            ]);
        }

        $periodMonth = now()->format('Y-m');
        foreach ([
            ['Rooms Division', 'room', 28000000, 7400000],
            ['Culinary & Veranda Dining', 'fnb', 5200000, 2150000],
            ['Aurelia Botanical Spa & Events', 'spa', 6500000, 1950000],
        ] as [$dept, $grp, $bRev, $bExp]) {
            DepartmentBudget::create([
                'department' => $dept,
                'source_type_group' => $grp,
                'period_month' => $periodMonth,
                'budgeted_revenue' => $bRev,
                'budgeted_expense' => $bExp,
            ]);
        }

        for ($d = 4; $d >= 0; $d--) {
            EnergyReading::create([
                'property_id' => $flagship->id,
                'reading_date' => now()->subDays($d)->toDateString(),
                'solar_kwh' => 410 + ($d * 14),
                'grid_kwh' => 285 - ($d * 8),
                'water_liters' => 14200 + ($d * 350),
                'recycled_water_liters' => 5400 + ($d * 180),
                'eco_suites_count' => 14 + ($d % 4),
                'carbon_offset_kg' => round((410 + ($d * 14)) * 0.42, 2),
                'notes' => 'Automated BMS HVAC eco-standby active across unoccupied wings.',
            ]);
        }

        // 14h. Hotel Editorial CMS Blocks, Collections & Media Library
        $cmsBlocks = [
            ['home', 'home_hero', '14 Bourdillon Crescent, Ikoyi, Lagos', 'Limestone calm, tailored to unhurried stays.', null, 'Twenty-four residences arranged around a private olive courtyard, wood-fired coastal dining, and a thermal botanical spa.', null, null, 'hero_home', null],
            ['home', 'home_story', 'Architecture & Tempo', 'A house built for quiet mornings and long dinners.', null, 'Maison Aurelia trades grand hotel theatre for warm Ikoyi limestone, brushed bronze, and unhurried West African hospitality. Check-in happens on a linen sofa with hibiscus infusion; billing stays transparent and strictly cashless across every outlet.', 'Read our story', '/about', 'hero_video_poster', 'about_story'],
            ['home', 'home_dining_split', 'Culinary & Cellar', 'The Veranda & Amber Cellar', null, 'Chef Laurent Moreau pairs line-caught Atlantic sea bass and heirloom grains with open-fire wood cooking and natural grower champagnes. Dine beneath the olive trees or summon white-linen service directly to your terrace.', 'Inspect seasonal menus', '/dining', 'dining_hero', 'restaurant_1'],
            ['home', 'home_spa_split', 'Wellness', 'Aurelia Botanical Spa', null, 'Limestone thermal pools, private steam hammams, and unhurried West African shea and neroli body rituals curated by Spa Director Soraia Mendes.', 'View treatments & thermal suites', '/spa', 'spa_hero', 'spa_1'],
            ['dining', 'dining_hero', 'Culinary & Cellar', 'The Veranda, Amber Bar & In-Suite Dining', null, 'Seasonal wood-fired tasting menus, botanical aperitifs, and 24-hour white-linen suite service.', null, null, 'dining_hero', null],
            ['spa', 'spa_hero', 'Thermal & Botanical Wellness', 'Aurelia Botanical Spa', null, 'Private hydrotherapy chambers, cedar saunas, and restorative indigenous oil rituals.', null, null, 'spa_hero', null],
            ['events', 'events_hero', 'Assemblies & Salons', 'The Pavilion & Boardrooms', null, 'Sunlit limestone salons, landscaped terrace receptions, and NDA-grade executive boardrooms.', null, null, 'events_hero', null],
            ['offers', 'offers_hero', 'Seasonal Privileges', 'Offers & Packages', null, 'Curated extended stays, culinary pairings, and direct-booking member privileges.', null, null, 'offer_1', null],
            ['about', 'about_story', 'Heritage Since 1968', 'Our Story & Leadership', null, 'Originally commissioned as a modernist private residence on Bourdillon Crescent in 1968, the property was restored in limestone, timber, and brushed bronze into a twenty-four room sanctuary dedicated to calm West African hospitality.', null, null, 'about_story', 'location_map_static'],
        ];
        foreach ($cmsBlocks as [$page, $key, $eye, $title, $sub, $body, $ctaLbl, $ctaUrl, $img1, $img2]) {
            CmsBlock::create([
                'page_slug' => $page,
                'section_key' => $key,
                'eyebrow' => $eye,
                'title' => $title,
                'subtitle' => $sub,
                'body' => $body,
                'cta_label' => $ctaLbl,
                'cta_url' => $ctaUrl,
                'image_key' => $img1,
                'secondary_image_key' => $img2,
                'is_published' => true,
                'updated_by_user_id' => $users['admin']->id,
            ]);
        }

        // Repeatable CMS Collections
        $collections = [
            // Offers
            ['offer', 'offer-stay5', 'Extended Sanctuary (5+ Nights)', 'Long Stay Privilege', 'Length of Stay', '15% off flexible rates plus one complimentary chauffeured airport transfer.', null, '5+ Nights', null, 'STAY5', 'offer_1', 1],
            ['offer', 'offer-aurelia15', 'Atelier Direct Privilege', 'Member Offer', 'Direct Web', '15% seasonal privilege when booking direct with privilege code AURELIA15.', null, 'Direct Web', null, 'AURELIA15', 'offer_2', 2],
            ['offer', 'offer-hammam-weekend', 'Hammam & Lagoon Weekend', 'Wellness Escape', 'Spa & Stay', 'Includes 90-minute botanical ritual and morning artisanal breakfast tray.', null, '2+ Nights', null, 'BAR', 'offer_3', 3],

            // Experiences
            ['experience', 'exp-lagoon', 'Private Lagoon Charter', 'Ikoyi Waterfront', 'Charters', 'Dusk architectural boat charter across Lagos Lagoon with chilled champagne.', null, '2.5 Hours', 'Up to 6', null, 'experiences_1', 1],
            ['experience', 'exp-chauffeur', 'Chauffeured Airport Arrival', 'VIP Aviation Wing', 'Transfers', 'Mercedes-Maybach S580 tarmac meet-and-greet with chilled hibiscus towels.', null, 'Door-to-Door', '3 Guests', null, 'experiences_2', 2],
            ['experience', 'exp-gallery', 'Ikoyi Private Gallery Walk', 'Curated Arts', 'Culture', 'Private curator-led walk through Ikoyi collector studios and sculpture gardens.', null, '3 Hours', 'Private', null, 'experiences_3', 3],
            ['experience', 'exp-garden', 'Chef Garden Tasting', 'The Veranda Kitchen', 'Culinary', 'Seven-course open-hearth tasting hosted at the herb conservatory table.', null, 'Evening', '2–8 Guests', null, 'experiences_4', 4],

            // Spa Treatments
            ['spa_treatment', 'spa-shea-neroli', 'Shea & Neroli Deep Restorative Ritual', 'Soraia Mendes', 'Body Ritual', 'Warm wildcrafted shea balm, neroli oil, basalt thermal stones.', 120000, '90 min', 'Garden Pavilion', 'Soraia Mendes', 'spa_1', 1],
            ['spa_treatment', 'spa-hammam', 'Limestone Hammam & Black Soap Purification', 'Amara Diallo', 'Thermal', 'Private steam chamber, eucalyptus savon noir exfoliation, cool lagoon mist.', 95000, '75 min', 'Garden Pavilion', 'Amara Diallo', 'spa_2', 2],
            ['spa_treatment', 'spa-facial', 'Botanical Facial Sculpt & Cryo Quartz', 'Kofi Mensah', 'Facial', 'Lymphatic sculptural massage with hibiscus peptide serum.', 88000, '60 min', 'Garden Pavilion', 'Kofi Mensah', 'spa_3', 3],
            ['spa_treatment', 'spa-couples', 'Couples Thermal Pavilion Immersion', 'Soraia Mendes', 'Couples Suite', 'Private garden hydrotherapy suite with herbal tea ceremony.', 215000, '120 min', 'Private Suite', 'Soraia Mendes', 'spa_4', 4],

            // Event Venues
            ['event_venue', 'venue-pavilion', 'The Pavilion Ballroom', 'Acoustic Timber Reception Hall', 'ballroom', 'Vaulted timber architecture opening onto the private limestone courtyard.', 1850000, 'Full Day', 'Up to 180 seated · Acoustic timber ceiling', 'The Pavilion Ballroom', 'ballroom_1', 1],
            ['event_venue', 'venue-garden-salon', 'Candlelit Garden Salon', 'Private Courtyard Banquet', 'ballroom', 'Intimate olive-garden reception room for gala dinners and private tastings.', 950000, 'Evening', 'Up to 70 seated · Courtyard doors', 'Limestone Courtyard Salon', 'ballroom_2', 2],
            ['event_venue', 'venue-lagoon-terrace', 'Lagoon Cocktail Terrace', 'Open-Air Reception Deck', 'ballroom', 'Overlooking Lagos Lagoon for golden-hour receptions and acoustic quartets.', 1200000, 'Evening', 'Up to 120 standing · Sunset view', 'Lagoon Terrace', 'ballroom_3', 3],
            ['event_venue', 'venue-boardroom-1', 'Bourdillon Boardroom I', 'Executive Summit Suite', 'meeting', 'Hand-rubbed walnut table, telepresence 4K display, dedicated pantry.', 450000, 'Full Day', '18 seats · Walnut table, dual 4K display, private pantry', 'Boardroom I', 'meeting_1', 4],
            ['event_venue', 'venue-briefing-lounge', 'Private Screening & Briefing Lounge', 'Diplomatic Briefing Room', 'meeting', 'Sound-isolated acoustic linen walls with encrypted conferencing.', 520000, 'Full Day', '24 seats · Acoustic linen walls, integrated conferencing', 'Diplomatic Lounge', 'meeting_2', 5],

            // Gallery Photos
            ['gallery_photo', 'gal-01', 'Evening Courtyard Reflection Pool', 'Architecture', 'Courtyard', 'Limestone colonnade illuminated at twilight.', null, null, null, null, 'gallery_1', 1],
            ['gallery_photo', 'gal-02', 'Aurelia Suite Salon', 'Residences', 'Suites', 'Hand-trowelled plaster walls and walnut joinery.', null, null, null, null, 'gallery_2', 2],
            ['gallery_photo', 'gal-03', 'The Veranda Dining Room', 'Culinary', 'Dining', 'Candlelit marble tables beneath palms.', null, null, null, null, 'gallery_3', 3],
            ['gallery_photo', 'gal-04', 'Thermal Bath Silence Hall', 'Wellness', 'Spa', 'Travertine reflection pool and cedar sauna.', null, null, null, null, 'gallery_4', 4],
            ['gallery_photo', 'gal-05', 'Penthouse Skyline Salon', 'Residences', 'Penthouse', 'Fifth-floor private terrace salon.', null, null, null, null, 'gallery_5', 5],
            ['gallery_photo', 'gal-06', 'Amber Cellar Onyx Bar', 'Culinary', 'Bar', 'Backlit onyx cellar counter.', null, null, null, null, 'gallery_6', 6],
            ['gallery_photo', 'gal-07', 'Lagoon Terrace Canopy', 'Residences', 'Terrace', 'Morning light across the lagoon loggia.', null, null, null, null, 'gallery_7', 7],
            ['gallery_photo', 'gal-08', 'The Pavilion Ballroom', 'Events', 'Gatherings', 'Vaulted timber doors bathed in afternoon light.', null, null, null, null, 'gallery_8', 8],
            ['gallery_photo', 'gal-09', 'Atlantic Sea Bass & Saffron', 'Culinary', 'Chef Table', 'Line-caught coastal tasting plate.', null, null, null, null, 'gallery_9', 9],
            ['gallery_photo', 'gal-10', 'Corner Garden Suite Bedroom', 'Residences', 'Suites', 'Dual-aspect views above Bourdillon Crescent.', null, null, null, null, 'gallery_10', 10],
            ['gallery_photo', 'gal-11', 'Courtyard Deluxe King', 'Residences', 'Rooms', 'Egyptian 600TC linen overlooking the olive court.', null, null, null, null, 'gallery_11', 11],
            ['gallery_photo', 'gal-12', 'Nocturne Courtyard Loggia', 'Architecture', 'Evening', 'Lantern reflections on calm water.', null, null, null, null, 'gallery_12', 12],

            // Leadership Team
            ['team_member', 'team-chidi', 'Chidi Nwosu', 'General Manager', 'Leadership', 'Two decades stewarding independent architectural properties across Lagos and London.', null, null, null, null, 'team_1', 1],
            ['team_member', 'team-laurent', 'Laurent Moreau', 'Executive Chef', 'Culinary', 'Classical French wood-hearth cooking anchored in coastal West African harvests.', null, null, null, null, 'team_2', 2],
            ['team_member', 'team-soraia', 'Soraia Mendes', 'Spa Director', 'Wellness', 'Botanical hydrotherapy and restorative indigenous bodywork specialist.', null, null, null, null, 'team_3', 3],
            ['team_member', 'team-amara', 'Amara Okafor', 'Head of Guest Experience', 'Concierge', 'Anticipatory guest journey design, diplomatic protocol, and private aviation.', null, null, null, null, 'team_4', 4],
        ];
        foreach ($collections as [$type, $slug, $title, $sub, $cat, $desc, $price, $dur, $cap, $badge, $img, $order]) {
            CmsCollection::create([
                'collection_type' => $type,
                'slug' => $slug,
                'title' => $title,
                'subtitle' => $sub,
                'category_label' => $cat,
                'description' => $desc,
                'price' => $price,
                'duration_label' => $dur,
                'capacity_label' => $cap,
                'badge_or_code' => $badge,
                'image_key' => $img,
                'sort_order' => $order,
                'is_published' => true,
                'updated_by_user_id' => $users['admin']->id,
            ]);
        }

        // Seed CMS Media Library registry matching built-in assets
        $mediaAssets = [
            ['hero_home', 'Courtyard Twilight Reflection Pool', 'Maison Aurelia limestone courtyard and evening pool', 'hero', '/images/hero_home.jpg', 'image/jpeg', 1920, 1080],
            ['room_deluxe_1', 'Courtyard Deluxe King Suite', 'Courtyard Deluxe King Suite interior', 'rooms', '/images/room_deluxe.jpg', 'image/jpeg', 1600, 1067],
            ['room_terrace_1', 'Lagoon Terrace King', 'Lagoon Terrace King sleeping pavilion and loggia', 'rooms', '/images/room_terrace.jpg', 'image/jpeg', 1600, 1067],
            ['room_suite_1', 'Ikoyi Conservatory Suite', 'Aurelia Suite living salon and dining library', 'rooms', '/images/room_suite.jpg', 'image/jpeg', 1600, 1067],
            ['room_corner_1', 'Bourdillon Corner Suite', 'Corner Garden Suite dual-aspect travertine bedroom', 'rooms', '/images/room_corner.jpg', 'image/jpeg', 1600, 1067],
            ['room_penthouse_1', 'Aurelia Penthouse Residence', 'The Penthouse Residence panoramic Ikoyi skyline salon', 'rooms', '/images/room_penthouse.jpg', 'image/jpeg', 1600, 1067],
            ['dining_hero', 'The Veranda Dining Room', 'The Veranda dining room at twilight', 'dining', '/images/dining_veranda.jpg', 'image/jpeg', 1920, 1080],
            ['restaurant_1', 'Atlantic Sea Bass Plating', 'Line-caught sea bass with saffron mousseline', 'dining', '/images/restaurant_1.jpg', 'image/jpeg', 1600, 1067],
            ['bar_1', 'Amber Cellar & Bar', 'Amber Cellar & Bar backlit onyx counter', 'dining', '/images/amber_bar.jpg', 'image/jpeg', 1600, 1067],
            ['spa_hero', 'Botanical Spa Thermal Pool', 'Aurelia Botanical Spa thermal reflection pool', 'spa', '/images/spa_hero.jpg', 'image/jpeg', 1920, 1080],
            ['ballroom_1', 'The Pavilion Ballroom', 'The Pavilion Ballroom with vaulted timber ceiling', 'events', '/images/ballroom_1.jpg', 'image/jpeg', 1600, 1067],
            ['location_map_static', 'Ikoyi Arrival & Location Map', '14 Bourdillon Crescent Ikoyi architectural location map', 'editorial', '/brand/location_map_static.svg', 'image/svg+xml', 1600, 900],
        ];
        foreach ($mediaAssets as [$mKey, $mTitle, $mAlt, $mCat, $mUrl, $mMime, $mW, $mH]) {
            CmsMediaAsset::create([
                'asset_key' => $mKey,
                'title' => $mTitle,
                'alt_text' => $mAlt,
                'category' => $mCat,
                'public_url' => $mUrl,
                'mime_type' => $mMime,
                'width' => $mW,
                'height' => $mH,
                'uploaded_by_user_id' => $users['admin']->id,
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
