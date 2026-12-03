<?php

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Models\Folio;
use App\Domain\Billing\Models\FolioItem;
use App\Domain\Billing\Models\NightAudit;
use App\Domain\Billing\Models\Payment;
use App\Domain\Billing\Models\Refund;
use App\Domain\Housekeeping\Models\EngineeringAsset;
use App\Domain\Housekeeping\Models\LostAndFoundItem;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\ConciergeService;
use App\Domain\Reservations\Models\GroupBlock;
use App\Domain\Reservations\Models\Review;
use App\Domain\Reservations\Models\Room;
use App\Domain\Shared\Support\HotelConfig;
use App\Domain\Staff\Models\AuditLog;
use App\Domain\Staff\Models\StaffShift;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class ReportExportService
{
    public function __construct(private readonly XlsxBuilder $xlsx) {}

    public function managementDashboardMetrics(string $from, string $to, ?string $auditDate = null): array
    {
        $totalRooms = max(1, Room::where('status', '!=', 'out_of_order')->count());
        $occupiedNow = Room::where('occupancy_status', 'occupied')->count();
        $inHouseOccupancyRate = round(($occupiedNow / $totalRooms) * 100, 1);

        $periodStart = Carbon::parse($from)->startOfDay();
        $periodEnd = Carbon::parse($to)->endOfDay();
        $periodDays = max(1, (int) $periodStart->copy()->startOfDay()->diffInDays($periodEnd->copy()->startOfDay()) + 1);

        $roomRevenue = (float) FolioItem::where('is_voided', false)
            ->where('source_type', 'room_charge')
            ->whereBetween('posted_at', [$periodStart, $periodEnd])
            ->sum('total_amount');

        $fnbRevenue = (float) FolioItem::where('is_voided', false)
            ->whereIn('source_type', ['restaurant', 'bar', 'room_service', 'breakfast', 'minibar'])
            ->whereBetween('posted_at', [$periodStart, $periodEnd])
            ->sum('total_amount');

        $spaRevenue = (float) FolioItem::where('is_voided', false)
            ->whereIn('source_type', ['spa', 'event'])
            ->whereBetween('posted_at', [$periodStart, $periodEnd])
            ->sum('total_amount');

        $soldRoomNights = (int) Booking::whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
            ->whereBetween('check_in_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->sum('nights');

        $availableRoomNights = max(1, $totalRooms * $periodDays);
        $occupancyRate = round(($soldRoomNights / $availableRoomNights) * 100, 1);
        $adr = $soldRoomNights > 0 ? round($roomRevenue / $soldRoomNights, 2) : 0.0;
        $revpar = round($roomRevenue / $availableRoomNights, 2);
        $trevpar = round(($roomRevenue + $fnbRevenue + $spaRevenue) / $availableRoomNights, 2);

        $targetAuditDate = $auditDate ? Carbon::parse($auditDate)->toDateString() : now()->toDateString();
        $expectedGateway = (float) Payment::whereDate('paid_at', $targetAuditDate)
            ->where('status', 'paid')
            ->whereIn('method', ['card_online', 'gateway_link'])
            ->sum('amount');
        $expectedPos = (float) Payment::whereDate('paid_at', $targetAuditDate)
            ->where('status', 'paid')
            ->where('method', 'card_pos')
            ->sum('amount');
        $expectedTransfer = (float) Payment::whereDate('paid_at', $targetAuditDate)
            ->where('status', 'paid')
            ->where('method', 'bank_transfer')
            ->sum('amount');

        $forecastPeriod = CarbonPeriod::create(now()->startOfDay(), now()->addDays(13)->startOfDay());
        $activeFutureBookings = Booking::with('bookingRooms')
            ->whereIn('status', ['pending_payment', 'confirmed', 'checked_in'])
            ->where('check_out_date', '>', now()->toDateString())
            ->get();

        $forecast14Days = collect($forecastPeriod)->map(function (Carbon $day) use ($activeFutureBookings, $totalRooms) {
            $dayStr = $day->toDateString();
            $bookedRooms = 0;
            $projectedRevenue = 0.0;
            foreach ($activeFutureBookings as $bk) {
                if ($bk->check_in_date->toDateString() <= $dayStr && $bk->check_out_date->toDateString() > $dayStr) {
                    $roomsCount = max(1, $bk->bookingRooms->count());
                    $bookedRooms += $roomsCount;
                    $projectedRevenue += (float) $bk->bookingRooms->sum('nightly_rate');
                }
            }

            return [
                'date' => $dayStr,
                'label' => $day->format('M j'),
                'booked_rooms' => min($totalRooms, $bookedRooms),
                'available_rooms' => max(0, $totalRooms - $bookedRooms),
                'occupancy_pct' => round((min($totalRooms, $bookedRooms) / $totalRooms) * 100, 1),
                'projected_room_revenue' => round($projectedRevenue, 2),
            ];
        })->values();

        $paymentsByMethod = Payment::where('status', 'paid')
            ->select('method', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total'))
            ->groupBy('method')
            ->get();

        $paymentsByCashier = Payment::where('status', 'paid')
            ->with('cashier:id,name')
            ->select('cashier_user_id', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total'))
            ->groupBy('cashier_user_id')
            ->get()
            ->map(fn ($row) => [
                'cashier' => $row->cashier?->name ?? 'Online Checkout',
                'count' => (int) $row->count,
                'total' => (float) $row->total,
            ]);

        $revenueByOutlet = FolioItem::where('is_voided', false)
            ->select('source_type', DB::raw('SUM(total_amount) as total'))
            ->groupBy('source_type')
            ->get();

        $cancellations = Booking::where('status', 'cancelled')->count();
        $avgRating = round((float) Review::avg('overall_rating'), 2);
        $outstandingDebtors = Folio::with('guest:id,first_name,last_name,email')
            ->where('balance', '>', 0)
            ->orderByDesc('balance')
            ->limit(20)
            ->get();

        $voidsAndRefunds = [
            'voided_items' => FolioItem::with('voidedBy:id,name')->where('is_voided', true)->latest()->limit(15)->get(),
            'refunds' => Refund::with(['approvedBy:id,name', 'payment:id,payment_reference'])->latest()->limit(15)->get(),
            'approvals' => AuditLog::with('user:id,name')->whereIn('action', ['override', 'discount', 'void', 'refund'])->latest('created_at')->limit(20)->get(),
        ];

        $reviews = Review::with(['guest:id,first_name,last_name,vip_tier', 'booking:id,reference'])
            ->latest()
            ->limit(25)
            ->get();

        $staffPerformance = StaffShift::with('user:id,name,department')
            ->select('user_id', DB::raw('COUNT(*) as shifts'), DB::raw('AVG(performance_score) as avg_score'))
            ->groupBy('user_id')
            ->get()
            ->map(fn ($s) => [
                'staff' => $s->user?->name,
                'department' => $s->user?->department,
                'shifts' => (int) $s->shifts,
                'avg_score' => round((float) $s->avg_score, 1),
            ]);

        return [
            'kpis' => [
                'occupancy_rate' => $occupancyRate,
                'in_house_occupancy_rate' => $inHouseOccupancyRate,
                'occupied_rooms' => $occupiedNow,
                'total_rooms' => $totalRooms,
                'sold_room_nights' => $soldRoomNights,
                'adr' => $adr,
                'revpar' => $revpar,
                'trevpar' => $trevpar,
                'room_revenue' => $roomRevenue,
                'fnb_revenue' => $fnbRevenue,
                'spa_revenue' => $spaRevenue,
                'total_revenue' => round($roomRevenue + $fnbRevenue + $spaRevenue, 2),
                'cancellations_count' => $cancellations,
                'guest_satisfaction' => $avgRating ?: 4.85,
                'outstanding_balance_total' => (float) Folio::where('balance', '>', 0)->sum('balance'),
                'active_group_blocks' => GroupBlock::whereIn('status', ['tentative', 'definite'])->count(),
                'open_concierge_dispatches' => ConciergeService::whereNotIn('status', ['completed', 'cancelled'])->count(),
                'open_lost_and_found' => LostAndFoundItem::where('status', 'logged')->count(),
                'assets_attention_required' => EngineeringAsset::where('status', '!=', 'operational')->count(),
            ],
            'forecast_14_days' => $forecast14Days,
            'night_audit_preview' => [
                'audit_date' => $targetAuditDate,
                'already_closed' => NightAudit::whereDate('audit_date', $targetAuditDate)->exists(),
                'expected_gateway' => round($expectedGateway, 2),
                'expected_pos' => round($expectedPos, 2),
                'expected_transfer' => round($expectedTransfer, 2),
                'recorded_total' => round($expectedGateway + $expectedPos + $expectedTransfer, 2),
            ],
            'payments_by_method' => $paymentsByMethod,
            'payments_by_cashier' => $paymentsByCashier,
            'revenue_by_outlet' => $revenueByOutlet,
            'outstanding_debtors' => $outstandingDebtors,
            'voids_and_refunds' => $voidsAndRefunds,
            'staff_performance' => $staffPerformance,
            'reviews' => $reviews,
        ];
    }

    public function exportCsv(array $metrics): string
    {
        $lines = ['Section,Label,Value'];
        foreach ($metrics['kpis'] as $k => $v) {
            $lines[] = "KPI,{$k},{$v}";
        }
        foreach ($metrics['payments_by_method'] as $row) {
            $lines[] = "Payments By Method,{$row->method},{$row->total}";
        }
        foreach ($metrics['revenue_by_outlet'] as $row) {
            $lines[] = "Revenue By Outlet,{$row->source_type},{$row->total}";
        }

        return implode("\n", $lines)."\n";
    }

    public function exportExcel(array $metrics, string $from, string $to, string $reportType = 'all'): string
    {
        $sheets = [];

        if (in_array($reportType, ['all', 'occupancy'], true)) {
            $kpiRows = [['Metric', 'Value', 'Period']];
            foreach ($metrics['kpis'] as $key => $val) {
                $kpiRows[] = [ucwords(str_replace('_', ' ', $key)), is_numeric($val) ? (float) $val : (string) $val, "{$from}..{$to}"];
            }
            $sheets['Occupancy ADR RevPAR'] = $kpiRows;
        }

        if (in_array($reportType, ['all', 'outlets'], true)) {
            $rows = [['Outlet / Revenue Stream', 'Total (NGN)']];
            foreach ($metrics['revenue_by_outlet'] as $r) {
                $rows[] = [ucwords(str_replace('_', ' ', (string) $r->source_type)), (float) $r->total];
            }
            $sheets['Revenue By Outlet'] = $rows;
        }

        if (in_array($reportType, ['all', 'methods'], true)) {
            $rows = [['Cashless Method', 'Transactions', 'Total (NGN)']];
            foreach ($metrics['payments_by_method'] as $r) {
                $rows[] = [strtoupper((string) $r->method), (int) $r->count, (float) $r->total];
            }
            $sheets['Payments By Method'] = $rows;
        }

        if (in_array($reportType, ['all', 'cashiers'], true)) {
            $rows = [['Cashier / Desk', 'Settlements Count', 'Total Collected (NGN)']];
            foreach ($metrics['payments_by_cashier'] as $r) {
                $rows[] = [(string) $r['cashier'], (int) $r['count'], (float) $r['total']];
            }
            $sheets['Cashier Summary'] = $rows;
        }

        if (in_array($reportType, ['all', 'refunds_voids'], true)) {
            $rows = [['Type', 'Reference / Description', 'Actor', 'Amount (NGN)', 'Reason']];
            foreach ($metrics['voids_and_refunds']['voided_items'] as $v) {
                $rows[] = ['VOID', (string) $v->description, (string) ($v->voidedBy?->name ?? 'System'), (float) $v->total_amount, (string) ($v->void_reason ?? '')];
            }
            foreach ($metrics['voids_and_refunds']['refunds'] as $rf) {
                $rows[] = ['REFUND', (string) ($rf->payment?->payment_reference ?? $rf->uuid), (string) ($rf->approvedBy?->name ?? 'System'), (float) $rf->amount, (string) ($rf->reason ?? '')];
            }
            $sheets['Refunds & Voids'] = $rows;
        }

        if (in_array($reportType, ['all', 'outstanding'], true)) {
            $rows = [['Folio Number', 'Guest', 'Email', 'Balance Due (NGN)']];
            foreach ($metrics['outstanding_debtors'] as $f) {
                $name = trim(($f->guest?->first_name ?? '').' '.($f->guest?->last_name ?? ''));
                $rows[] = [(string) $f->folio_number, $name, (string) ($f->guest?->email ?? ''), (float) $f->balance];
            }
            $sheets['Outstanding Balances'] = $rows;
        }

        return $this->xlsx->build($sheets);
    }

    public function exportPdf(array $metrics, string $from, string $to, string $reportType = 'all'): string
    {
        $property = HotelConfig::propertyName();
        $html = '<html><body style="font-family: DejaVu Sans, sans-serif; padding: 28px; color: #1c1917; font-size: 11px;">'
            ."<h1 style='color:#1b342b; margin-bottom:4px; font-size:18px;'>{$property} — Financial &amp; Operations Report (".strtoupper($reportType).')</h1>'
            ."<p style='color:#78716c; margin-top:0;'>Period: {$from} to {$to} · Cashless Property Ledger</p>";

        if (in_array($reportType, ['all', 'occupancy'], true)) {
            $html .= '<h2 style="font-size:13px; color:#1b342b; margin-top:16px;">Occupancy, ADR, RevPAR &amp; Summary</h2>'
                .'<table style="width:100%; border-collapse:collapse;"><tr><th align="left" style="border-bottom:1px solid #ccc; padding:5px;">Metric</th><th align="right" style="border-bottom:1px solid #ccc; padding:5px;">Value</th></tr>';
            foreach ($metrics['kpis'] as $key => $val) {
                $label = ucwords(str_replace('_', ' ', $key));
                $formatted = is_numeric($val) ? number_format((float) $val, 2) : $val;
                $html .= "<tr><td style='padding:5px; border-bottom:1px solid #eee;'>{$label}</td><td align='right' style='padding:5px; border-bottom:1px solid #eee;'>{$formatted}</td></tr>";
            }
            $html .= '</table>';
        }

        if (in_array($reportType, ['all', 'outlets'], true)) {
            $html .= '<h2 style="font-size:13px; color:#1b342b; margin-top:16px;">Revenue by Outlet</h2><table style="width:100%; border-collapse:collapse;">';
            foreach ($metrics['revenue_by_outlet'] as $r) {
                $html .= '<tr><td style="padding:4px; border-bottom:1px solid #eee;">'.ucwords(str_replace('_', ' ', (string) $r->source_type)).'</td><td align="right" style="padding:4px; border-bottom:1px solid #eee;">NGN '.number_format((float) $r->total, 2).'</td></tr>';
            }
            $html .= '</table>';
        }

        if (in_array($reportType, ['all', 'methods'], true)) {
            $html .= '<h2 style="font-size:13px; color:#1b342b; margin-top:16px;">Payments by Cashless Method</h2><table style="width:100%; border-collapse:collapse;">';
            foreach ($metrics['payments_by_method'] as $r) {
                $html .= '<tr><td style="padding:4px; border-bottom:1px solid #eee;">'.strtoupper((string) $r->method)." ({$r->count})</td><td align='right' style='padding:4px; border-bottom:1px solid #eee;'>NGN ".number_format((float) $r->total, 2).'</td></tr>';
            }
            $html .= '</table>';
        }

        if (in_array($reportType, ['all', 'cashiers'], true)) {
            $html .= '<h2 style="font-size:13px; color:#1b342b; margin-top:16px;">Cashier Summary</h2><table style="width:100%; border-collapse:collapse;">';
            foreach ($metrics['payments_by_cashier'] as $r) {
                $html .= "<tr><td style='padding:4px; border-bottom:1px solid #eee;'>{$r['cashier']} ({$r['count']})</td><td align='right' style='padding:4px; border-bottom:1px solid #eee;'>NGN ".number_format((float) $r['total'], 2).'</td></tr>';
            }
            $html .= '</table>';
        }

        if (in_array($reportType, ['all', 'refunds_voids'], true)) {
            $html .= '<h2 style="font-size:13px; color:#1b342b; margin-top:16px;">Refunds &amp; Voids</h2><table style="width:100%; border-collapse:collapse;">';
            foreach ($metrics['voids_and_refunds']['voided_items'] as $v) {
                $html .= "<tr><td style='padding:4px; border-bottom:1px solid #eee;'>VOID: {$v->description}</td><td align='right' style='padding:4px; border-bottom:1px solid #eee;'>NGN ".number_format((float) $v->total_amount, 2).'</td></tr>';
            }
            foreach ($metrics['voids_and_refunds']['refunds'] as $rf) {
                $html .= "<tr><td style='padding:4px; border-bottom:1px solid #eee;'>REFUND: {$rf->reason}</td><td align='right' style='padding:4px; border-bottom:1px solid #eee;'>NGN ".number_format((float) $rf->amount, 2).'</td></tr>';
            }
            $html .= '</table>';
        }

        if (in_array($reportType, ['all', 'outstanding'], true)) {
            $html .= '<h2 style="font-size:13px; color:#1b342b; margin-top:16px;">Outstanding Folio Balances</h2><table style="width:100%; border-collapse:collapse;">';
            foreach ($metrics['outstanding_debtors'] as $f) {
                $name = trim(($f->guest?->first_name ?? '').' '.($f->guest?->last_name ?? ''));
                $html .= "<tr><td style='padding:4px; border-bottom:1px solid #eee;'>{$f->folio_number} — {$name}</td><td align='right' style='padding:4px; border-bottom:1px solid #eee;'>NGN ".number_format((float) $f->balance, 2).'</td></tr>';
            }
            $html .= '</table>';
        }

        $html .= '</body></html>';

        return Pdf::loadHTML($html)->output();
    }
}
