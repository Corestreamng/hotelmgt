<?php

use App\Domain\Reservations\Models\Rate;
use App\Domain\Reservations\Models\RatePlan;
use App\Domain\Reservations\Models\Room;
use App\Domain\Reservations\Models\RoomType;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Database\Seeders\HotelDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

it('enforces min stay, closed dates, rate plan rules, and releases inventory on cancellation and no-show', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(HotelDataSeeder::class);

    $roomType = RoomType::where('slug', 'courtyard-deluxe')->firstOrFail();
    $bar = RatePlan::where('code', 'BAR')->firstOrFail();
    $weekendPlan = RatePlan::create([
        'code' => 'WKND2',
        'name' => 'Weekend Escape',
        'type' => 'weekend',
        'min_nights' => 2,
        'max_nights' => 4,
        'weekend_only' => true,
        'is_active' => true,
    ]);

    // Closed to arrival on +30 days, closed to departure on +32 days, min_stay 3 on +35 days
    $closedArrival = now()->addDays(30)->toDateString();
    $closedDep = now()->addDays(32)->toDateString();
    $minStayDate = now()->addDays(35)->toDateString();

    Rate::create([
        'room_type_id' => $roomType->id,
        'rate_plan_id' => $bar->id,
        'start_date' => $closedArrival,
        'end_date' => $closedArrival,
        'price' => 250000,
        'closed_to_arrival' => true,
    ]);
    Rate::create([
        'room_type_id' => $roomType->id,
        'rate_plan_id' => $bar->id,
        'start_date' => $closedDep,
        'end_date' => $closedDep,
        'price' => 250000,
        'closed_to_departure' => true,
    ]);
    Rate::create([
        'room_type_id' => $roomType->id,
        'rate_plan_id' => $bar->id,
        'start_date' => $minStayDate,
        'end_date' => $minStayDate,
        'price' => 250000,
        'min_stay' => 3,
    ]);

    // Closed to arrival blocks booking
    $this->postJson('/api/v1/public/bookings', [
        'room_type_id' => $roomType->id,
        'check_in_date' => $closedArrival,
        'check_out_date' => now()->addDays(31)->toDateString(),
        'adults' => 2,
        'guest' => ['first_name' => 'A', 'last_name' => 'B', 'email' => 'cta@example.com'],
    ])->assertStatus(422);

    // Closed to departure blocks booking
    $this->postJson('/api/v1/public/bookings', [
        'room_type_id' => $roomType->id,
        'check_in_date' => now()->addDays(31)->toDateString(),
        'check_out_date' => $closedDep,
        'adults' => 2,
        'guest' => ['first_name' => 'A', 'last_name' => 'B', 'email' => 'ctd@example.com'],
    ])->assertStatus(422);

    // Min stay 3 blocks 2-night booking
    $this->postJson('/api/v1/public/bookings', [
        'room_type_id' => $roomType->id,
        'check_in_date' => $minStayDate,
        'check_out_date' => now()->addDays(37)->toDateString(),
        'adults' => 2,
        'guest' => ['first_name' => 'A', 'last_name' => 'B', 'email' => 'minstay@example.com'],
    ])->assertStatus(422);

    // Weekend-only plan rejects non-Fri/Sat check-in (find next Monday)
    $monday = now()->next(CarbonInterface::MONDAY)->toDateString();
    $this->postJson('/api/v1/public/bookings', [
        'room_type_id' => $roomType->id,
        'check_in_date' => $monday,
        'check_out_date' => Carbon::parse($monday)->addDays(2)->toDateString(),
        'adults' => 2,
        'rate_plan_code' => $weekendPlan->code,
        'guest' => ['first_name' => 'A', 'last_name' => 'B', 'email' => 'wknd@example.com'],
    ])->assertStatus(422);

    // Cancellation & No-Show release inventory
    $penthouse = RoomType::where('slug', 'aurelia-penthouse-residence')->firstOrFail();
    Room::where('room_type_id', $penthouse->id)->where('number', '!=', '504')->update(['status' => 'out_of_order']);

    $in = now()->addDays(60)->toDateString();
    $out = now()->addDays(62)->toDateString();

    $b1 = $this->postJson('/api/v1/public/bookings', [
        'room_type_id' => $penthouse->id,
        'check_in_date' => $in,
        'check_out_date' => $out,
        'adults' => 2,
        'guest' => ['first_name' => 'Rel', 'last_name' => 'One', 'email' => 'rel1@example.com'],
    ])->assertStatus(201);

    // Second booking fails while active
    $this->postJson('/api/v1/public/bookings', [
        'room_type_id' => $penthouse->id,
        'check_in_date' => $in,
        'check_out_date' => $out,
        'adults' => 2,
        'guest' => ['first_name' => 'Rel', 'last_name' => 'Two', 'email' => 'rel2@example.com'],
    ])->assertStatus(422);

    // Cancel releases inventory
    $frontDesk = User::where('email', 'frontdesk@maisonaurelia.com')->firstOrFail();
    Sanctum::actingAs($frontDesk);
    $this->postJson('/api/v1/front-desk/bookings/'.$b1->json('data.booking.uuid').'/cancel', ['reason' => 'Change of itinerary'])->assertOk();

    $b2 = $this->postJson('/api/v1/public/bookings', [
        'room_type_id' => $penthouse->id,
        'check_in_date' => $in,
        'check_out_date' => $out,
        'adults' => 2,
        'guest' => ['first_name' => 'Rel', 'last_name' => 'Two', 'email' => 'rel2@example.com'],
    ])->assertStatus(201);

    // Mark no-show also releases inventory
    $this->postJson('/api/v1/front-desk/bookings/'.$b2->json('data.booking.uuid').'/no-show')->assertOk();
    $this->postJson('/api/v1/public/bookings', [
        'room_type_id' => $penthouse->id,
        'check_in_date' => $in,
        'check_out_date' => $out,
        'adults' => 2,
        'guest' => ['first_name' => 'Rel', 'last_name' => 'Three', 'email' => 'rel3@example.com'],
    ])->assertStatus(201);
});
