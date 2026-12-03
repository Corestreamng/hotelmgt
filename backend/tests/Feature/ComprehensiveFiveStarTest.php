<?php

use App\Domain\Billing\Models\Payment;
use App\Domain\Housekeeping\Models\EngineeringAsset;
use App\Domain\Housekeeping\Models\LostAndFoundItem;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\Guest;
use App\Domain\Reservations\Models\Room;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Staff\Models\AuditLog;
use App\Models\User;
use Database\Seeders\HotelDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(HotelDataSeeder::class);
});

it('creates corporate group blocks, enforces allocation caps, and bills pickups at agreed rate', function () {
    $frontDesk = User::where('email', 'frontdesk@maisonaurelia.com')->firstOrFail();
    $roomType = RoomType::where('slug', 'lagoon-terrace')->firstOrFail();
    Sanctum::actingAs($frontDesk);

    $createRes = $this->postJson('/api/v1/front-desk/group-blocks', [
        'block_code' => 'GRP-OIL-SUMMIT',
        'name' => 'Atlantic Energy Directors Summit',
        'organization_name' => 'Atlantic Upstream Holdings',
        'contact_email' => 'travel@atlanticupstream.ng',
        'room_type_id' => $roomType->id,
        'rooms_allocated' => 1,
        'agreed_nightly_rate' => 240000,
        'check_in_date' => now()->addDays(25)->toDateString(),
        'check_out_date' => now()->addDays(27)->toDateString(),
        'cutoff_date' => now()->addDays(21)->toDateString(),
        'billing_instruction' => 'master_room_only',
    ])->assertCreated();

    $blockUuid = $createRes->json('data.uuid');

    $pickupRes = $this->postJson("/api/v1/front-desk/group-blocks/{$blockUuid}/pickup", [
        'guest' => [
            'first_name' => 'Chinedu',
            'last_name' => 'Eze',
            'email' => 'ceze@atlanticupstream.ng',
            'phone' => '+234 803 555 0199',
        ],
    ])->assertCreated();

    expect((float) $pickupRes->json('data.booking.total_room_amount'))->toBe(480000.0)
        ->and($pickupRes->json('data.group_block.rooms_picked_up'))->toBe(1);

    // Second pickup beyond rooms_allocated=1 must fail
    $this->postJson("/api/v1/front-desk/group-blocks/{$blockUuid}/pickup", [
        'guest' => [
            'first_name' => 'Bola',
            'last_name' => 'Tinubu-Guest',
            'email' => 'bguest@atlanticupstream.ng',
        ],
    ])->assertStatus(422);
});

it('dispatches bell desk chauffeur service, posts folio transfer charge, and logs audited guest ID download', function () {
    Storage::fake('local');
    $guestUser = User::where('email', 'guest@maisonaurelia.com')->firstOrFail();
    $frontDesk = User::where('email', 'frontdesk@maisonaurelia.com')->firstOrFail();
    $booking = Booking::where('status', 'checked_in')->firstOrFail();
    $booking->guest->update(['user_id' => $guestUser->id]);

    Sanctum::actingAs($guestUser);
    $file = UploadedFile::fake()->image('passport.png');
    $this->post("/api/v1/guest/stays/{$booking->uuid}/digital-checkin", [
        'id_type' => 'passport',
        'id_number' => 'A00918273',
        'nationality' => 'Nigerian',
        'arrival_time' => '14:00',
        'preferences' => json_encode(['pillow' => 'Goose Down']),
        'id_document' => $file,
    ])->assertOk();

    Sanctum::actingAs($frontDesk);
    $download = $this->get("/api/v1/front-desk/guests/{$booking->guest->uuid}/id-document");
    $download->assertOk();

    expect(AuditLog::where('action', 'view_id_document')->where('auditable_type', Guest::class)->exists())->toBeTrue();

    $initialBalance = (float) $booking->primaryFolio->fresh()->balance;
    $dispatch = $this->postJson('/api/v1/operations/concierge-logistics', [
        'booking_id' => $booking->id,
        'service_type' => 'airport_transfer',
        'flight_number' => 'BA 075',
        'vehicle_assigned' => 'Mercedes-Maybach S580',
        'driver_name' => 'Tunde Bakare',
        'fee_amount' => 150000,
    ])->assertCreated();

    expect((float) $booking->primaryFolio->fresh()->balance)->toBeGreaterThan($initialBalance);

    $srvUuid = $dispatch->json('data.uuid');
    $this->patchJson("/api/v1/operations/concierge-logistics/{$srvUuid}", [
        'status' => 'completed',
    ])->assertOk()->assertJsonPath('data.status', 'completed');
});

it('generates daily stayover tasks, posts minibar charges, tracks lost and found, and logs engineering telemetry', function () {
    $hk = User::where('email', 'housekeeping@maisonaurelia.com')->firstOrFail();
    $maint = User::where('email', 'maintenance@maisonaurelia.com')->firstOrFail();
    $booking = Booking::where('status', 'checked_in')->firstOrFail();
    $room = Room::firstOrFail();

    Sanctum::actingAs($hk);
    $this->postJson('/api/v1/operations/housekeeping/generate-daily', [
        'task_type' => 'stayover_turn',
    ])->assertCreated();

    $beforeBal = (float) $booking->primaryFolio->fresh()->balance;
    $this->postJson('/api/v1/operations/housekeeping/minibar-charge', [
        'booking_id' => $booking->id,
        'description' => 'Vintage Champagne Half-Bottle & Macadamia Jar',
        'amount' => 65000,
        'source_type' => 'minibar',
    ])->assertCreated();
    expect((float) $booking->primaryFolio->fresh()->balance)->toBeGreaterThan($beforeBal);

    $lnf = $this->postJson('/api/v1/operations/lost-and-found', [
        'room_id' => $room->id,
        'description' => 'Cartier Cufflinks Box',
        'location_found' => 'Wardrobe Top Shelf',
    ])->assertCreated();

    $lnfUuid = $lnf->json('data.uuid');
    $this->patchJson("/api/v1/operations/lost-and-found/{$lnfUuid}", [
        'status' => 'claimed',
        'claimed_by_name' => 'Kofi Mensah',
    ])->assertOk();
    expect(LostAndFoundItem::where('uuid', $lnfUuid)->value('status'))->toBe('claimed');

    Sanctum::actingAs($maint);
    $asset = $this->postJson('/api/v1/operations/assets', [
        'name' => 'Chilled Water Pump #2',
        'category' => 'hvac',
        'location' => 'Plantroom B1',
        'reading_metric' => '4.2 bar / 62Hz',
    ])->assertCreated();

    $assetUuid = $asset->json('data.uuid');
    $this->patchJson("/api/v1/operations/assets/{$assetUuid}", [
        'status' => 'operational',
        'reading_metric' => '4.5 bar / 60Hz (Serviced)',
    ])->assertOk();
    expect(EngineeringAsset::where('uuid', $assetUuid)->value('reading_metric'))->toBe('4.5 bar / 60Hz (Serviced)');
});

it('returns 14-day occupancy forecast and accurate live night audit preview totals matching DB payments', function () {
    $manager = User::where('email', 'manager@maisonaurelia.com')->firstOrFail();
    Sanctum::actingAs($manager);

    $today = now()->toDateString();
    $res = $this->getJson("/api/v1/management/dashboard?audit_date={$today}")->assertOk();

    expect($res->json('data.forecast_14_days'))->toHaveCount(14)
        ->and($res->json('data.kpis.trevpar'))->toBeGreaterThan(0);

    $expectedGw = (float) Payment::whereDate('paid_at', $today)
        ->where('status', 'paid')
        ->whereIn('method', ['card_online', 'gateway_link'])
        ->sum('amount');
    $expectedPos = (float) Payment::whereDate('paid_at', $today)
        ->where('status', 'paid')
        ->where('method', 'card_pos')
        ->sum('amount');

    expect((float) $res->json('data.night_audit_preview.expected_gateway'))->toBe(round($expectedGw, 2))
        ->and((float) $res->json('data.night_audit_preview.expected_pos'))->toBe(round($expectedPos, 2));
});
