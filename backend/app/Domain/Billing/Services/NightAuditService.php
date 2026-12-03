<?php

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Models\FolioItem;
use App\Domain\Billing\Models\NightAudit;
use App\Domain\Billing\Models\Payment;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\Room;
use App\Domain\Shared\Services\AuditService;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NightAuditService
{
    public function __construct(private readonly AuditService $auditService) {}

    public function runClose(
        string $date,
        float $gatewaySettled,
        float $posSettled,
        float $transferSettled,
        User $actor
    ): NightAudit {
        return DB::transaction(function () use ($date, $gatewaySettled, $posSettled, $transferSettled, $actor) {
            $auditDate = Carbon::parse($date)->toDateString();

            if (NightAudit::whereDate('audit_date', $auditDate)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages([
                    'audit_date' => ["Night audit for {$auditDate} has already been closed and cannot be run twice."],
                ]);
            }

            $totalSellableRooms = max(1, Room::where('status', '!=', 'out_of_order')->count());

            $occupiedRooms = Booking::query()
                ->where('status', 'checked_in')
                ->count();

            $occupancyRate = round(($occupiedRooms / $totalSellableRooms) * 100, 2);

            $roomRevenue = (float) FolioItem::whereDate('posted_at', $auditDate)
                ->where('is_voided', false)
                ->where('source_type', 'room_charge')
                ->sum('total_amount');

            $fnbRevenue = (float) FolioItem::whereDate('posted_at', $auditDate)
                ->where('is_voided', false)
                ->whereIn('source_type', ['restaurant', 'bar', 'room_service', 'breakfast', 'minibar'])
                ->sum('total_amount');

            $spaRevenue = (float) FolioItem::whereDate('posted_at', $auditDate)
                ->where('is_voided', false)
                ->whereIn('source_type', ['spa', 'event'])
                ->sum('total_amount');

            $adr = $occupiedRooms > 0 ? round($roomRevenue / $occupiedRooms, 2) : 0.0;
            $revpar = round($roomRevenue / $totalSellableRooms, 2);

            $recordedTotal = (float) Payment::whereDate('paid_at', $auditDate)
                ->where('status', 'paid')
                ->sum('amount');

            $settledTotal = round($gatewaySettled + $posSettled + $transferSettled, 2);
            $variance = round($recordedTotal - $settledTotal, 2);

            $audit = NightAudit::create([
                'audit_date' => $auditDate,
                'closed_by_user_id' => $actor->id,
                'rooms_occupied' => $occupiedRooms,
                'occupancy_rate' => $occupancyRate,
                'adr' => $adr,
                'revpar' => $revpar,
                'room_revenue' => $roomRevenue,
                'fnb_revenue' => $fnbRevenue,
                'spa_revenue' => $spaRevenue,
                'gateway_settled_total' => $gatewaySettled,
                'pos_settled_total' => $posSettled,
                'transfer_settled_total' => $transferSettled,
                'recorded_payments_total' => $recordedTotal,
                'variance_amount' => $variance,
                'status' => abs($variance) < 1.0 ? 'balanced' : 'variance_flagged',
                'summary' => [
                    'total_sellable_rooms' => $totalSellableRooms,
                    'total_revenue' => round($roomRevenue + $fnbRevenue + $spaRevenue, 2),
                    'settled_total' => $settledTotal,
                ],
                'closed_at' => now(),
            ]);

            $this->auditService->record(
                'night_audit',
                $audit,
                null,
                [
                    'audit_date' => $auditDate,
                    'status' => $audit->status,
                    'variance_amount' => $variance,
                ],
                'Night audit close executed',
                $actor->id
            );

            return $audit;
        });
    }
}
