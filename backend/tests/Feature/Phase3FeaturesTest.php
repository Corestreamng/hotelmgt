<?php

use App\Domain\Dining\Models\Outlet;
use App\Domain\Housekeeping\Models\InventoryItem;
use App\Domain\Housekeeping\Models\Supplier;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\Review;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Shared\Contracts\SmsGatewayInterface;
use App\Domain\Shared\Services\Sms\TermiiSmsGateway;
use App\Domain\Staff\Models\StaffShift;
use App\Mail\HotelCommunicationMail;
use App\Models\User;
use Database\Seeders\HotelDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(HotelDataSeeder::class);
});

it('handles digital pre-arrival check-in with ID file upload, preferences, and queues email and SMS', function () {
    Storage::fake('local');
    Mail::fake();

    $guestUser = User::where('email', 'guest@maisonaurelia.com')->firstOrFail();
    $booking = Booking::where('status', 'confirmed')->firstOrFail();
    $booking->guest->update(['user_id' => $guestUser->id]);

    Sanctum::actingAs($guestUser);

    $file = UploadedFile::fake()->create('passport-scan.pdf', 120, 'application/pdf');
    $response = $this->post("/api/v1/guest/stays/{$booking->uuid}/digital-checkin", [
        'id_type' => 'passport',
        'id_number' => 'P99887766',
        'nationality' => 'Nigerian',
        'arrival_time' => '15:45',
        'preferences' => json_encode(['pillow' => 'Buckwheat', 'floor' => 'High Floor', 'dietary' => 'Vegetarian']),
        'id_document' => $file,
    ]);

    $response->assertOk();
    $booking->refresh();
    expect($booking->digital_check_in_completed_at)->not->toBeNull()
        ->and($booking->guest->id_document_uploaded)->toBeTrue()
        ->and($booking->guest->preferences['pillow'])->toBe('Buckwheat');

    Storage::disk('local')->assertExists($booking->guest->id_document_path);
    Mail::assertSent(HotelCommunicationMail::class);
});

it('exercises Nigerian Termii SMS adapter with HTTP fake and default Log SMS gateway', function () {
    $logDriver = app(SmsGatewayInterface::class);
    $res = $logDriver->send('+234 803 555 0101', 'Maison Aurelia confirmation test');
    expect($res['driver'])->toBe('log')->and($res['status'])->toBe('logged');

    config()->set('hotel.sms.live_http', true);
    config()->set('hotel.sms.termii.api_key', 'TL_TEST_SECRET');
    Http::fake([
        'https://api.ng.termii.com/*' => Http::response(['message_id' => 'TER-8821'], 200),
    ]);

    $termii = new TermiiSmsGateway;
    $out = $termii->send('08035550101', 'Receipt REC-2026-00010 issued');
    expect($out['driver'])->toBe('termii')
        ->and($out['status'])->toBe('sent')
        ->and($out['to'])->toBe('2348035550101')
        ->and($out['message_id'])->toBe('TER-8821');
});

it('books public and guest spa/event deposits, concierge read status, and operations CRUD', function () {
    // Public event booking with deposit
    $this->postJson('/api/v1/public/services', [
        'category' => 'event',
        'service_name' => 'Private Sunset Soiree',
        'therapist_or_resource' => 'Aurelia Ballroom',
        'scheduled_date' => now()->addDays(5)->toDateString(),
        'start_time' => '18:00',
        'end_time' => '22:00',
        'participants' => 24,
        'price' => 900000,
        'deposit_amount' => 450000,
        'charge_method' => 'card_online',
        'guest' => ['first_name' => 'Ada', 'last_name' => 'Eze', 'email' => 'ada.event@example.com'],
    ])->assertStatus(201)->assertJsonPath('data.service_booking.category', 'event');

    // Guest concierge send & staff mark-read
    $guest = User::where('email', 'guest@maisonaurelia.com')->firstOrFail();
    $stay = Booking::where('reference', 'AUR-2026-0101')->firstOrFail();
    Sanctum::actingAs($guest);
    $this->postJson("/api/v1/guest/stays/{$stay->uuid}/concierge", ['body' => 'Please arrange airport pickup.'])->assertStatus(201);

    $frontDesk = User::where('email', 'frontdesk@maisonaurelia.com')->firstOrFail();
    Sanctum::actingAs($frontDesk);
    $this->postJson("/api/v1/front-desk/bookings/{$stay->uuid}/concierge/read")->assertOk();

    // Manager operations: supplier + PO + shift + attendance
    $manager = User::where('email', 'manager@maisonaurelia.com')->firstOrFail();
    Sanctum::actingAs($manager);

    $this->postJson('/api/v1/operations/suppliers', [
        'name' => 'Victoria Island Roasters',
        'category' => 'f_and_b',
        'contact_name' => 'Tomiwa Ade',
        'email' => 'orders@viroasters.example',
        'phone' => '+2348091112222',
    ])->assertStatus(201);
    expect(Supplier::where('name', 'Victoria Island Roasters')->exists())->toBeTrue();

    $invItem = InventoryItem::firstOrFail();
    $this->postJson('/api/v1/operations/purchase-orders', [
        'supplier_name' => 'Victoria Island Roasters',
        'department' => 'Culinary & Dining',
        'items' => [['inventory_item_id' => $invItem->id, 'name' => $invItem->name, 'quantity' => 10, 'unit_cost' => 15000]],
    ])->assertStatus(201);

    $shiftRes = $this->postJson('/api/v1/operations/shifts', [
        'user_id' => $frontDesk->id,
        'department' => 'Front Office',
        'shift_date' => now()->addDay()->toDateString(),
        'start_time' => '15:00',
        'end_time' => '23:00',
        'handover_notes' => 'Monitor late flights from LHR.',
    ])->assertStatus(201);

    $shiftUuid = $shiftRes->json('data.uuid');
    $this->patchJson("/api/v1/operations/shifts/{$shiftUuid}", [
        'action' => 'clock_in',
        'handover_notes' => 'Arrived on shift; all suites ready.',
    ])->assertOk()->assertJsonPath('data.status', 'checked_in');
    expect(StaffShift::where('uuid', $shiftUuid)->firstOrFail()->attendance_in_at)->not->toBeNull();
});

it('exports valid XLSX Excel workbooks, moderates reviews, and provides admin filters and role editing', function () {
    $manager = User::where('email', 'manager@maisonaurelia.com')->firstOrFail();
    Sanctum::actingAs($manager);

    // Excel XLSX binary check (PK zip magic header)
    $excelRes = $this->get('/api/v1/management/exports/excel?report_type=all');
    $excelRes->assertOk();
    expect(substr($excelRes->getContent(), 0, 2))->toBe('PK');

    // Review moderation
    $review = Review::firstOrFail();
    $this->patchJson("/api/v1/management/reviews/{$review->uuid}", [
        'is_published' => true,
        'staff_response' => 'Grateful for your thoughtful reflection.',
    ])->assertOk()->assertJsonPath('data.staff_response', 'Grateful for your thoughtful reflection.');

    // Admin controls
    $admin = User::where('email', 'admin@maisonaurelia.com')->firstOrFail();
    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/admin/audit-logs?action=create')->assertOk();
    $this->putJson('/api/v1/admin/integrations', [
        'default_gateway' => 'paystack',
        'sms_driver' => 'termii',
        'termii_sender_id' => 'MaisonAur',
    ])->assertOk()->assertJsonPath('data.termii_sender_id', 'MaisonAur');

    $planRes = $this->postJson('/api/v1/admin/rate-plans', [
        'code' => 'HARMATTAN26',
        'name' => 'Harmattan Retreat Rate',
        'type' => 'seasonal',
        'discount_percent' => 10,
        'min_nights' => 2,
    ])->assertStatus(201);

    $rt = RoomType::firstOrFail();
    $this->postJson('/api/v1/admin/rates', [
        'room_type_id' => $rt->id,
        'rate_plan_id' => $planRes->json('data.id'),
        'start_date' => now()->addDays(20)->toDateString(),
        'end_date' => now()->addDays(25)->toDateString(),
        'price' => 275000,
        'min_stay' => 2,
    ])->assertStatus(201);

    $outlet = Outlet::firstOrFail();
    $this->postJson('/api/v1/admin/menu-items', [
        'outlet_id' => $outlet->id,
        'name' => 'Saffron Lagoon Bisque',
        'category' => 'Starter',
        'price' => 29000,
    ])->assertStatus(201);

    $hkRole = Role::where('name', 'housekeeping')->firstOrFail();
    $perms = $hkRole->permissions->pluck('name')->all();
    $this->patchJson("/api/v1/admin/roles/{$hkRole->id}/permissions", [
        'permissions' => $perms,
    ])->assertOk();
});
