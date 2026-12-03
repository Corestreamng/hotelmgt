<?php

use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Shared\Contracts\WhatsAppGatewayInterface;
use App\Domain\Staff\Models\AuditLog;
use App\Domain\Staff\Models\Notification;
use App\Jobs\SendGuestCommunicationJob;
use App\Models\User;
use Database\Seeders\HotelDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(HotelDataSeeder::class);
});

it('serves unified role-aware command dashboard summary, properties, and WhatsApp communication logs', function () {
    Mail::fake();
    $manager = User::where('email', 'manager@maisonaurelia.com')->firstOrFail();
    $guest = User::where('email', 'guest@maisonaurelia.com')->firstOrFail();

    Sanctum::actingAs($manager);
    $res = $this->getJson('/api/v1/dashboard/summary')->assertOk();
    expect($res->json('data.properties'))->toHaveCount(3)
        ->and($res->json('data.platform_health.version'))->toBe('2.4.0-pms')
        ->and($res->json('data.operations.occupancy_pct'))->toBeGreaterThanOrEqual(0);

    Sanctum::actingAs($guest);
    $guestRes = $this->getJson('/api/v1/dashboard/summary')->assertOk();
    expect($guestRes->json('data.guest_summary.loyalty_tier'))->toBe('obsidian');

    // Verify WhatsApp + SMS multi-channel logging via SendGuestCommunicationJob
    SendGuestCommunicationJob::dispatchSync(
        userId: $guest->id,
        category: 'pre_arrival',
        email: $guest->email,
        phone: '+2348095550190',
        headline: 'Suite 301 Express Arrival',
        emailBody: 'Your suite is prepared.',
        smsText: 'Maison Aurelia: Suite 301 is prepared.'
    );

    expect(Notification::where('user_id', $guest->id)->where('channel', 'whatsapp')->exists())->toBeTrue();

    $wa = app(WhatsAppGatewayInterface::class)->sendTemplate('+2348095550190', 'checkin_ready', 'Suite 301 ready');
    expect($wa['channel'])->toBe('whatsapp')->and($wa['status'])->toBe('logged');
});

it('completes contactless lobby kiosk lookup and check-in with digital key dispense', function () {
    $arrival = Booking::where('reference', 'AUR-2026-0104')->firstOrFail();
    expect($arrival->status)->toBe('confirmed');

    $this->postJson('/api/v1/public/kiosk/lookup', [
        'reference' => 'AUR-2026-0104',
        'last_name' => 'Beaumont',
    ])->assertOk()->assertJsonPath('data.reference', 'AUR-2026-0104');

    $checkIn = $this->postJson('/api/v1/public/kiosk/check-in', [
        'reference' => 'AUR-2026-0104',
        'last_name' => 'Beaumont',
    ])->assertOk();

    expect($checkIn->json('data.checked_in'))->toBeTrue()
        ->and($checkIn->json('data.booking.digital_key_code'))->not->toBeNull();
});

it('manages waitlist entries and encodes/rotates/revokes audited door lock credentials', function () {
    $frontDesk = User::where('email', 'frontdesk@maisonaurelia.com')->firstOrFail();
    $roomType = RoomType::firstOrFail();
    $stay = Booking::where('status', 'checked_in')->firstOrFail();

    Sanctum::actingAs($frontDesk);
    $wl = $this->postJson('/api/v1/front-desk/waitlist', [
        'room_type_id' => $roomType->id,
        'guest_name' => 'Ambassador Bello',
        'guest_email' => 'abello@embassy.ng',
        'check_in_date' => now()->addDays(4)->toDateString(),
        'check_out_date' => now()->addDays(6)->toDateString(),
    ])->assertCreated();

    $wlUuid = $wl->json('data.uuid');
    $this->patchJson("/api/v1/front-desk/waitlist/{$wlUuid}", ['status' => 'notified'])
        ->assertOk()->assertJsonPath('data.status', 'notified');

    $rotated = $this->postJson("/api/v1/front-desk/bookings/{$stay->uuid}/issue-key", ['action' => 'rotate'])->assertOk();
    expect($rotated->json('data.digital_key_code'))->toStartWith('AUR-');

    $revoked = $this->postJson("/api/v1/front-desk/bookings/{$stay->uuid}/issue-key", ['action' => 'revoke'])->assertOk();
    expect($revoked->json('data.digital_key_code'))->toBeNull()
        ->and(AuditLog::where('action', 'door_key')->exists())->toBeTrue();
});

it('supports competitor rates, budgets vs actuals, custom report builder, accounting ERP export, properties, and energy logs', function () {
    $manager = User::where('email', 'manager@maisonaurelia.com')->firstOrFail();
    $admin = User::where('email', 'admin@maisonaurelia.com')->firstOrFail();
    $maint = User::where('email', 'maintenance@maisonaurelia.com')->firstOrFail();

    Sanctum::actingAs($manager);
    $this->postJson('/api/v1/management/competitor-rates', [
        'competitor_name' => 'Ikoyi Riverside Reserve',
        'room_category_label' => 'King Residence',
        'our_rate' => 220000,
        'competitor_rate' => 235000,
    ])->assertCreated();

    $this->postJson('/api/v1/management/budgets', [
        'department' => 'Rooms Division',
        'source_type_group' => 'room',
        'budgeted_revenue' => 30000000,
        'budgeted_expense' => 7500000,
    ])->assertOk();

    $customJson = $this->getJson('/api/v1/management/custom-report?sources=room_charge,restaurant&format=json')->assertOk();
    expect($customJson->json('data.count'))->toBeGreaterThan(0);

    $xeroCsv = $this->get('/api/v1/management/exports/accounting?system=xero')->assertOk();
    expect($xeroCsv->getContent())->toContain('4000,"Rooms Accommodation Revenue"');

    Sanctum::actingAs($admin);
    $this->postJson('/api/v1/admin/properties', [
        'code' => 'AUR-KGL-04',
        'name' => 'Aurelia Kigali Terrace',
        'city' => 'Kigali',
        'country' => 'Rwanda',
        'rooms_count' => 20,
        'status' => 'pre_opening',
    ])->assertCreated();

    Sanctum::actingAs($maint);
    $this->postJson('/api/v1/operations/sustainability', [
        'reading_date' => now()->toDateString(),
        'solar_kwh' => 500,
        'grid_kwh' => 210,
        'water_liters' => 13800,
        'recycled_water_liters' => 6100,
        'eco_suites_count' => 18,
    ])->assertCreated()->assertJsonPath('data.carbon_offset_kg', '210.00');
});
