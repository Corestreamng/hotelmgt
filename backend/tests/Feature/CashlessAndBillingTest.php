<?php

use App\Domain\Billing\Models\Folio;
use App\Domain\Billing\Models\Payment;
use App\Domain\Billing\Models\Receipt;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Staff\Models\AuditLog;
use App\Models\User;
use Database\Seeders\HotelDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(HotelDataSeeder::class);
});

it('rejects any attempt to record a cash payment across API and domain model', function () {
    $frontDesk = User::where('email', 'frontdesk@maisonaurelia.com')->firstOrFail();
    Sanctum::actingAs($frontDesk);

    $folio = Folio::firstOrFail();

    $res = $this->postJson("/api/v1/billing/folios/{$folio->uuid}/pay", [
        'method' => 'cash',
        'amount' => 50000,
    ]);
    $res->assertStatus(422);

    expect(fn () => Payment::create([
        'folio_id' => $folio->id,
        'booking_id' => $folio->booking_id,
        'payment_reference' => 'CASH-ATTEMPT',
        'idempotency_key' => 'CASH-ATTEMPT-IDEMP',
        'gateway' => 'pos_terminal',
        'method' => 'cash',
        'amount' => 50000,
        'currency' => 'NGN',
        'status' => 'paid',
    ]))->toThrow(InvalidArgumentException::class);
});

it('enforces idempotency keys, generates sequential PDF receipts, and logs duplicate reprints', function () {
    $manager = User::where('email', 'manager@maisonaurelia.com')->firstOrFail();
    Sanctum::actingAs($manager);

    $folio = Folio::where('balance', '>', 0)->firstOrFail();
    $payload = [
        'method' => 'card_pos',
        'amount' => 25000,
        'idempotency_key' => 'IDEMP-TEST-999',
        'pos_terminal_ref' => 'POS-999',
    ];

    $first = $this->postJson("/api/v1/billing/folios/{$folio->uuid}/pay", $payload)->assertOk();
    $second = $this->postJson("/api/v1/billing/folios/{$folio->uuid}/pay", $payload)->assertOk();

    expect($first->json('data.idempotent_replay'))->toBeFalse();
    expect($second->json('data.idempotent_replay'))->toBeTrue();
    expect($first->json('data.payment.uuid'))->toBe($second->json('data.payment.uuid'));

    $receiptUuid = $first->json('data.payment.receipt.uuid');
    $pdfRes = $this->get("/api/v1/billing/receipts/{$receiptUuid}/pdf?reprint=1");
    $pdfRes->assertOk();
    expect($pdfRes->headers->get('content-type'))->toContain('application/pdf');

    $receipt = Receipt::where('uuid', $receiptUuid)->firstOrFail();
    expect($receipt->print_count)->toBe(2);

    $reprintLog = AuditLog::where('action', 'reprint')->where('auditable_id', $receipt->id)->first();
    expect($reprintLog)->not->toBeNull();
});

it('blocks check-out on an unpaid folio unless a manager overrides with a recorded reason', function () {
    $frontDesk = User::where('email', 'frontdesk@maisonaurelia.com')->firstOrFail();
    $manager = User::where('email', 'manager@maisonaurelia.com')->firstOrFail();
    $booking = Booking::where('reference', 'AUR-2026-0103')->firstOrFail(); // Unpaid in-house stay

    Sanctum::actingAs($frontDesk);
    $this->postJson("/api/v1/front-desk/bookings/{$booking->uuid}/check-out")
        ->assertStatus(422)
        ->assertJsonValidationErrors(['balance']);

    Sanctum::actingAs($manager);
    // Even manager cannot override without a reason
    $this->postJson("/api/v1/front-desk/bookings/{$booking->uuid}/check-out")
        ->assertStatus(422);

    // Manager override with reason succeeds and writes to immutable audit log
    $this->postJson("/api/v1/front-desk/bookings/{$booking->uuid}/check-out", [
        'override_reason' => 'Approved corporate billing transfer to Northern Energy Holdings',
    ])->assertOk()->assertJsonPath('data.status', 'checked_out');

    $overrideAudit = AuditLog::where('action', 'override')->latest('created_at')->first();
    expect($overrideAudit)->not->toBeNull();
    expect($overrideAudit->reason)->toContain('Northern Energy');
    expect(fn () => $overrideAudit->delete())->toThrow(LogicException::class);
});

it('creates a dynamic virtual account for bank transfers and verifies before issuing receipt', function () {
    $accountant = User::where('email', 'accountant@maisonaurelia.com')->firstOrFail();
    Sanctum::actingAs($accountant);

    $pendingTransfer = Payment::where('method', 'bank_transfer')->where('status', 'awaiting_verification')->firstOrFail();
    expect($pendingTransfer->virtual_account_number)->not->toBeNull();

    $res = $this->postJson("/api/v1/billing/payments/{$pendingTransfer->uuid}/verify-transfer", [
        'use_gateway_check' => true,
    ]);

    $res->assertOk()->assertJsonPath('data.status', 'paid');
    expect($res->json('data.receipt.receipt_number'))->toStartWith('REC-');
});
