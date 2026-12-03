<?php

use App\Domain\Billing\Gateways\PaymentGatewayManager;
use App\Domain\Billing\Models\Folio;
use App\Domain\Billing\Models\Payment;
use App\Domain\Staff\Models\AuditLog;
use App\Models\User;
use Database\Seeders\HotelDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(HotelDataSeeder::class);
});

it('blocks cash payments at API, Eloquent model, and direct MySQL DB insert layers', function () {
    $frontDesk = User::where('email', 'frontdesk@maisonaurelia.com')->firstOrFail();
    Sanctum::actingAs($frontDesk);
    $folio = Folio::firstOrFail();

    // 1. API validation layer
    $this->postJson("/api/v1/billing/folios/{$folio->uuid}/pay", [
        'method' => 'cash',
        'amount' => 10000,
    ])->assertStatus(422);

    // 2. Eloquent model guard
    expect(fn () => Payment::create([
        'folio_id' => $folio->id,
        'booking_id' => $folio->booking_id,
        'payment_reference' => 'CASH-MODEL',
        'idempotency_key' => 'CASH-MODEL-KEY',
        'gateway' => 'pos_terminal',
        'method' => 'cash',
        'amount' => 10000,
        'currency' => 'NGN',
        'status' => 'paid',
    ]))->toThrow(InvalidArgumentException::class);

    // 3. Direct DB enum insert guard
    if (DB::getDriverName() === 'mysql') {
        expect(fn () => DB::table('payments')->insert([
            'uuid' => (string) Str::uuid(),
            'folio_id' => $folio->id,
            'booking_id' => $folio->booking_id,
            'payment_reference' => 'CASH-DB-RAW',
            'idempotency_key' => 'CASH-DB-RAW-KEY',
            'gateway' => 'pos_terminal',
            'method' => 'cash',
            'amount' => 10000,
            'currency' => 'NGN',
            'status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]))->toThrow(QueryException::class);
    }
});

it('processes valid Monnify, Paystack, and Flutterwave webhooks and rejects and logs invalid or replayed webhooks', function () {
    $pendingPayments = [];
    $folio = Folio::where('balance', '>', 0)->firstOrFail();

    foreach (['monnify', 'paystack', 'flutterwave'] as $idx => $gw) {
        $pendingPayments[$gw] = Payment::create([
            'folio_id' => $folio->id,
            'booking_id' => $folio->booking_id,
            'payment_reference' => "WH-{$gw}-00{$idx}",
            'idempotency_key' => "WH-IDEMP-{$gw}-00{$idx}",
            'gateway' => $gw,
            'method' => 'card_online',
            'amount' => 25000,
            'currency' => 'NGN',
            'status' => 'pending',
        ]);
    }

    // 1. Monnify sample payload + HMAC-SHA512 signature
    $monnifyBody = json_encode([
        'eventType' => 'SUCCESSFUL_TRANSACTION',
        'eventData' => [
            'paymentReference' => $pendingPayments['monnify']->payment_reference,
            'amountPaid' => 25000,
            'paymentStatus' => 'PAID',
        ],
    ]);
    $monnifySig = hash_hmac('sha512', $monnifyBody, (string) config('hotel.gateways.monnify.webhook_secret'));

    $this->call('POST', '/api/v1/webhooks/payments/monnify', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_MONNIFY_SIGNATURE' => $monnifySig,
    ], $monnifyBody)->assertOk();
    expect($pendingPayments['monnify']->fresh()->status)->toBe('paid');

    // Replay of Monnify webhook rejected and logged
    $this->call('POST', '/api/v1/webhooks/payments/monnify', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_MONNIFY_SIGNATURE' => $monnifySig,
    ], $monnifyBody)->assertStatus(409);
    expect(AuditLog::where('action', 'webhook_replay_rejected')->exists())->toBeTrue();

    // 2. Paystack sample payload + x-paystack-signature
    $paystackBody = json_encode([
        'event' => 'charge.success',
        'data' => [
            'reference' => $pendingPayments['paystack']->payment_reference,
            'amount' => 2500000,
            'status' => 'success',
        ],
    ]);
    $paystackSig = hash_hmac('sha512', $paystackBody, (string) config('hotel.gateways.paystack.webhook_secret'));

    $this->call('POST', '/api/v1/webhooks/payments/paystack', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_PAYSTACK_SIGNATURE' => $paystackSig,
    ], $paystackBody)->assertOk();
    expect($pendingPayments['paystack']->fresh()->status)->toBe('paid');

    // 3. Flutterwave sample payload + verif-hash
    $flwBody = json_encode([
        'event' => 'charge.completed',
        'data' => [
            'tx_ref' => $pendingPayments['flutterwave']->payment_reference,
            'amount' => 25000,
            'status' => 'successful',
        ],
    ]);
    $this->call('POST', '/api/v1/webhooks/payments/flutterwave', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_VERIF_HASH' => (string) config('hotel.gateways.flutterwave.webhook_hash'),
    ], $flwBody)->assertOk();
    expect($pendingPayments['flutterwave']->fresh()->status)->toBe('paid');

    // 4. Invalid signature rejected with 401 and logged
    $this->call('POST', '/api/v1/webhooks/payments/paystack', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_PAYSTACK_SIGNATURE' => 'tampered-signature',
    ], $paystackBody)->assertStatus(401);
    expect(AuditLog::where('action', 'webhook_rejected')->exists())->toBeTrue();
});

it('exercises Monnify, Paystack, and Flutterwave HTTP gateway drivers against faked sandbox endpoints', function () {
    config(['hotel.live_http' => true]);

    Http::fake([
        'sandbox.monnify.com/api/v1/auth/login' => Http::response(['responseBody' => ['accessToken' => 'mnfy_tok']], 200),
        'sandbox.monnify.com/api/v1/merchant/transactions/init-payment' => Http::response([
            'responseBody' => ['transactionReference' => 'MNFY-LIVE-1', 'checkoutUrl' => 'https://sandbox.monnify.com/checkout/1'],
        ], 200),
        'api.paystack.co/transaction/initialize' => Http::response([
            'data' => ['access_code' => 'PSK-LIVE-1', 'authorization_url' => 'https://checkout.paystack.com/1'],
        ], 200),
        'api.flutterwave.com/v3/payments' => Http::response([
            'data' => ['link' => 'https://checkout.flutterwave.com/1'],
        ], 200),
    ]);

    $folio = Folio::firstOrFail();
    $manager = app(PaymentGatewayManager::class);
    $customer = ['name' => 'Nadia Vance', 'email' => 'guest@maisonaurelia.com'];

    foreach (['monnify', 'paystack', 'flutterwave'] as $gw) {
        $payment = new Payment([
            'folio_id' => $folio->id,
            'booking_id' => $folio->booking_id,
            'payment_reference' => "FAKE-{$gw}-001",
            'amount' => 45000,
            'currency' => 'NGN',
        ]);
        $res = $manager->driver($gw)->initializePayment($payment, $customer);
        expect($res['gateway'])->toBe($gw);
        expect($res['checkout_url'])->toStartWith('https://');
    }
});
