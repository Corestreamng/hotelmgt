<?php

use App\Domain\Dining\Models\Outlet;
use App\Domain\Reservations\Models\Booking;
use App\Models\User;
use Database\Seeders\HotelDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(HotelDataSeeder::class);
});

it('enforces strict role-based access control across portals', function () {
    $guest = User::where('email', 'guest@maisonaurelia.com')->firstOrFail();
    $housekeeping = User::where('email', 'housekeeping@maisonaurelia.com')->firstOrFail();
    $frontDesk = User::where('email', 'frontdesk@maisonaurelia.com')->firstOrFail();
    $admin = User::where('email', 'admin@maisonaurelia.com')->firstOrFail();

    Sanctum::actingAs($guest);
    $this->getJson('/api/v1/front-desk/workspace')->assertStatus(403);
    $this->getJson('/api/v1/management/dashboard')->assertStatus(403);
    $this->getJson('/api/v1/admin/overview')->assertStatus(403);
    $this->getJson('/api/v1/guest/dashboard')->assertOk();

    Sanctum::actingAs($housekeeping);
    $this->getJson('/api/v1/operations/housekeeping')->assertOk();
    $this->getJson('/api/v1/management/dashboard')->assertStatus(403);
    $this->getJson('/api/v1/admin/overview')->assertStatus(403);

    Sanctum::actingAs($frontDesk);
    $this->getJson('/api/v1/front-desk/workspace')->assertOk();
    $this->postJson('/api/v1/management/night-audits', [
        'audit_date' => now()->toDateString(),
        'gateway_settled_total' => 0,
        'pos_settled_total' => 0,
        'transfer_settled_total' => 0,
    ])->assertStatus(403);

    Sanctum::actingAs($admin);
    $this->getJson('/api/v1/admin/overview')->assertOk();
    $this->getJson('/api/v1/management/dashboard')->assertOk();
});

it('routes guest service requests and in-suite dining to staff queues and posts charges to folio', function () {
    $guest = User::where('email', 'guest@maisonaurelia.com')->firstOrFail();
    $restaurant = User::where('email', 'restaurant@maisonaurelia.com')->firstOrFail();
    $booking = Booking::where('reference', 'AUR-2026-0101')->with('primaryFolio')->firstOrFail();
    $initialTotalCharges = (float) $booking->primaryFolio->total_charges;

    Sanctum::actingAs($guest);
    $outlet = Outlet::where('type', 'room_service')->with('menuItems')->firstOrFail();
    $menuItem = $outlet->menuItems->firstOrFail();

    $orderRes = $this->postJson("/api/v1/guest/stays/{$booking->uuid}/orders", [
        'outlet_id' => $outlet->id,
        'charge_method' => 'room_folio',
        'items' => [['menu_item_id' => $menuItem->id, 'quantity' => 1]],
    ]);
    $orderRes->assertStatus(201)->assertJsonPath('data.status', 'pending');
    $orderUuid = $orderRes->json('data.uuid');

    // Folio automatically increased
    $booking->primaryFolio->refresh();
    expect((float) $booking->primaryFolio->total_charges)->toBeGreaterThan($initialTotalCharges);

    // Kitchen staff advances order status
    Sanctum::actingAs($restaurant);
    $this->patchJson("/api/v1/operations/dining/orders/{$orderUuid}/status", ['status' => 'ready'])
        ->assertOk()
        ->assertJsonPath('data.status', 'ready');

    // Guest sees live updated status
    Sanctum::actingAs($guest);
    $stayView = $this->getJson("/api/v1/guest/stays/{$booking->uuid}")->assertOk();
    $matchingOrder = collect($stayView->json('data.orders'))->firstWhere('uuid', $orderUuid);
    expect($matchingOrder['status'])->toBe('ready');
});
