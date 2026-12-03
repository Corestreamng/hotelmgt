<?php

use App\Domain\Billing\Models\Payment;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Staff\Models\AuditLog;
use App\Models\User;
use Database\Seeders\HotelDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(HotelDataSeeder::class);
});

it('requires manager approval and writes before/after audit entries for discount, void, refund, and rate override', function () {
    $frontDesk = User::where('email', 'frontdesk@maisonaurelia.com')->firstOrFail();
    $manager = User::where('email', 'manager@maisonaurelia.com')->firstOrFail();

    $booking = Booking::where('reference', 'AUR-2026-0101')->with('primaryFolio.items')->firstOrFail();
    $folio = $booking->primaryFolio;
    $item = $folio->items->where('is_voided', false)->firstOrFail();
    $payment = Payment::where('folio_id', $folio->id)->where('status', 'paid')->firstOrFail();

    // Non-manager blocked on all 4 approval actions
    Sanctum::actingAs($frontDesk);
    $this->postJson("/api/v1/billing/folios/{$folio->uuid}/discount", ['amount' => 10000, 'reason' => 'VIP'])->assertStatus(403);
    $this->postJson("/api/v1/billing/folios/{$folio->uuid}/items/{$item->uuid}/void", ['reason' => 'Error'])->assertStatus(403);
    $this->postJson("/api/v1/billing/payments/{$payment->uuid}/refund", ['amount' => 10000, 'reason' => 'Comp'])->assertStatus(403);
    $this->postJson("/api/v1/front-desk/bookings/{$booking->uuid}/rate-override", ['nightly_rate' => 380000, 'reason' => 'Match'])->assertStatus(403);

    // Manager succeeds on all 4 and every action records before_values & after_values
    Sanctum::actingAs($manager);

    $this->postJson("/api/v1/billing/folios/{$folio->uuid}/discount", ['amount' => 15000, 'reason' => 'Returning patron'])->assertOk();
    $discountLog = AuditLog::where('action', 'discount')->latest('id')->first();
    expect($discountLog->before_values)->not->toBeNull()->and($discountLog->after_values)->not->toBeNull();

    $this->postJson("/api/v1/billing/folios/{$folio->uuid}/items/{$item->uuid}/void", ['reason' => 'Duplicate entry'])->assertOk();
    $voidLog = AuditLog::where('action', 'void')->latest('id')->first();
    expect($voidLog->before_values['is_voided'])->toBeFalse()->and($voidLog->after_values['is_voided'])->toBeTrue();

    $this->postJson("/api/v1/billing/payments/{$payment->uuid}/refund", ['amount' => 25000, 'reason' => 'Partial spa adjustment'])->assertOk();
    $refundLog = AuditLog::where('action', 'refund')->latest('id')->first();
    expect($refundLog->before_values)->not->toBeNull()->and($refundLog->after_values['amount'])->toBe(25000);

    $this->postJson("/api/v1/front-desk/bookings/{$booking->uuid}/rate-override", ['nightly_rate' => 390000, 'reason' => 'Corporate parity'])->assertOk();
    $overrideLog = AuditLog::where('action', 'override')->where('auditable_id', $booking->id)->latest('id')->first();
    expect($overrideLog->before_values['nightly_rate'])->toBe(440000)->and($overrideLog->after_values['nightly_rate'])->toBe(390000);
});

it('keeps audit_logs immutable across routes, Eloquent model, and MySQL database triggers', function () {
    $auditRoutes = collect(Route::getRoutes()->getRoutes())->filter(
        fn ($r) => str_contains($r->uri(), 'audit')
    );
    foreach ($auditRoutes as $route) {
        expect($route->methods())->not->toContain('PUT', 'PATCH', 'DELETE');
    }

    $log = AuditLog::firstOrFail();
    expect(fn () => $log->update(['reason' => 'tampered']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);

    if (DB::getDriverName() === 'mysql') {
        expect(fn () => DB::table('audit_logs')->where('id', $log->id)->update(['reason' => 'tampered']))
            ->toThrow(QueryException::class);
        expect(fn () => DB::table('audit_logs')->where('id', $log->id)->delete())
            ->toThrow(QueryException::class);
    }
});

it('flags payment variances during night audit and prevents closing the same date twice', function () {
    $accountant = User::where('email', 'accountant@maisonaurelia.com')->firstOrFail();
    Sanctum::actingAs($accountant);

    $today = now()->toDateString();

    // Seeded payments exist for today, so passing mismatched settlement totals flags variance
    $first = $this->postJson('/api/v1/management/night-audits', [
        'audit_date' => $today,
        'gateway_settled_total' => 1000,
        'pos_settled_total' => 0,
        'transfer_settled_total' => 0,
    ]);
    $first->assertOk()->assertJsonPath('data.status', 'variance_flagged');
    expect((float) $first->json('data.variance_amount'))->not->toBe(0.0);

    // Running night audit twice for the same business date is blocked
    $this->postJson('/api/v1/management/night-audits', [
        'audit_date' => $today,
        'gateway_settled_total' => 1000,
        'pos_settled_total' => 0,
        'transfer_settled_total' => 0,
    ])->assertStatus(422);
});

dataset('role_endpoint_matrix', [
    'guest' => [
        'guest@maisonaurelia.com',
        ['/api/v1/guest/dashboard'],
        ['/api/v1/front-desk/workspace', '/api/v1/operations/housekeeping', '/api/v1/operations/dining', '/api/v1/operations/maintenance', '/api/v1/management/dashboard', '/api/v1/admin/overview'],
    ],
    'front_desk' => [
        'frontdesk@maisonaurelia.com',
        ['/api/v1/front-desk/workspace', '/api/v1/operations/housekeeping', '/api/v1/operations/maintenance'],
        ['/api/v1/management/dashboard', '/api/v1/admin/overview', '/api/v1/operations/dining'],
    ],
    'housekeeping' => [
        'housekeeping@maisonaurelia.com',
        ['/api/v1/operations/housekeeping', '/api/v1/operations/maintenance', '/api/v1/operations/inventory'],
        ['/api/v1/front-desk/workspace', '/api/v1/management/dashboard', '/api/v1/admin/overview'],
    ],
    'restaurant' => [
        'restaurant@maisonaurelia.com',
        ['/api/v1/operations/dining', '/api/v1/operations/inventory'],
        ['/api/v1/front-desk/workspace', '/api/v1/operations/housekeeping', '/api/v1/management/dashboard', '/api/v1/admin/overview'],
    ],
    'maintenance' => [
        'maintenance@maisonaurelia.com',
        ['/api/v1/operations/maintenance', '/api/v1/operations/inventory'],
        ['/api/v1/front-desk/workspace', '/api/v1/operations/housekeeping', '/api/v1/management/dashboard', '/api/v1/admin/overview'],
    ],
    'accountant' => [
        'accountant@maisonaurelia.com',
        ['/api/v1/management/dashboard', '/api/v1/billing/transfers'],
        ['/api/v1/operations/housekeeping', '/api/v1/operations/dining', '/api/v1/admin/overview'],
    ],
    'manager' => [
        'manager@maisonaurelia.com',
        ['/api/v1/front-desk/workspace', '/api/v1/operations/housekeeping', '/api/v1/operations/dining', '/api/v1/operations/maintenance', '/api/v1/management/dashboard', '/api/v1/admin/overview'],
        [],
    ],
    'admin' => [
        'admin@maisonaurelia.com',
        ['/api/v1/front-desk/workspace', '/api/v1/operations/housekeeping', '/api/v1/operations/dining', '/api/v1/operations/maintenance', '/api/v1/management/dashboard', '/api/v1/admin/overview'],
        [],
    ],
]);

it('enforces the role-to-endpoint permission matrix across all 8 roles', function (string $email, array $allowed, array $forbidden) {
    $user = User::where('email', $email)->firstOrFail();
    Sanctum::actingAs($user);

    foreach ($allowed as $endpoint) {
        $this->getJson($endpoint)->assertStatus(200);
    }

    foreach ($forbidden as $endpoint) {
        $this->getJson($endpoint)->assertStatus(403);
    }
})->with('role_endpoint_matrix');
