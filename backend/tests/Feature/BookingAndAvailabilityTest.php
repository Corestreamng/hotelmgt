<?php

use App\Domain\Reservations\Models\Room;
use App\Domain\Reservations\Models\RoomType;
use Database\Seeders\HotelDataSeeder;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(HotelDataSeeder::class);
});

it('allows a visitor to search availability, book, pay online, and receive confirmation, calendar ics, and pdf receipt', function () {
    $checkIn = now()->addDays(20)->toDateString();
    $checkOut = now()->addDays(23)->toDateString();

    $avail = $this->getJson("/api/v1/public/availability?check_in_date={$checkIn}&check_out_date={$checkOut}&adults=2&promo_code=AURELIA15");
    $avail->assertOk()->assertJsonPath('success', true);
    expect($avail->json('data'))->not->toBeEmpty();

    $roomTypeId = $avail->json('data.0.room_type.id');

    $bookingRes = $this->postJson('/api/v1/public/bookings', [
        'room_type_id' => $roomTypeId,
        'check_in_date' => $checkIn,
        'check_out_date' => $checkOut,
        'adults' => 2,
        'promo_code' => 'AURELIA15',
        'extras' => ['breakfast', 'airport_pickup'],
        'guest' => [
            'first_name' => 'Sadiq',
            'last_name' => 'Alabi',
            'email' => 'sadiq.alabi@example.com',
            'phone' => '+2348012345678',
        ],
    ]);

    $bookingRes->assertStatus(201)->assertJsonPath('data.booking.status', 'pending_payment');
    $bookingUuid = $bookingRes->json('data.booking.uuid');
    $totalAmount = (float) $bookingRes->json('data.booking.total_amount');

    // Download calendar ICS
    $icsRes = $this->get("/api/v1/public/bookings/{$bookingUuid}/calendar.ics");
    $icsRes->assertOk();
    expect($icsRes->getContent())->toContain('BEGIN:VCALENDAR')->toContain('Maison Aurelia');

    // Pay online via Monnify
    $payRes = $this->postJson("/api/v1/public/bookings/{$bookingUuid}/pay", [
        'method' => 'card_online',
        'gateway' => 'monnify',
        'amount' => $totalAmount,
        'idempotency_key' => 'TEST-PUBLIC-PAY-001',
        'complete_immediately' => true,
    ]);

    $payRes->assertOk()
        ->assertJsonPath('data.booking.status', 'confirmed')
        ->assertJsonPath('data.payment.status', 'paid');

    expect($payRes->json('data.payment.receipt.receipt_number'))->toStartWith('REC-');
});

it('prevents two guests from booking the same remaining room inventory for overlapping nights', function () {
    $penthouse = RoomType::where('slug', 'aurelia-penthouse-residence')->firstOrFail();
    // Mark all penthouse rooms except 504 out_of_order so exactly 1 room remains sellable
    Room::where('room_type_id', $penthouse->id)
        ->where('number', '!=', '504')
        ->update(['status' => 'out_of_order']);

    $checkIn = now()->addDays(40)->toDateString();
    $checkOut = now()->addDays(42)->toDateString();

    $first = $this->postJson('/api/v1/public/bookings', [
        'room_type_id' => $penthouse->id,
        'check_in_date' => $checkIn,
        'check_out_date' => $checkOut,
        'adults' => 2,
        'guest' => ['first_name' => 'Guest', 'last_name' => 'One', 'email' => 'one@example.com'],
    ]);
    $first->assertStatus(201);

    $second = $this->postJson('/api/v1/public/bookings', [
        'room_type_id' => $penthouse->id,
        'check_in_date' => $checkIn,
        'check_out_date' => $checkOut,
        'adults' => 2,
        'guest' => ['first_name' => 'Guest', 'last_name' => 'Two', 'email' => 'two@example.com'],
    ]);
    $second->assertStatus(422);
});
