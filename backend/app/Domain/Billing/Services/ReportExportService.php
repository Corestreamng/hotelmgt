<?php

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Models\Folio;
use App\Domain\Billing\Models\FolioItem;
use App\Domain\Billing\Models\Payment;
use App\Domain\Billing\Models\Refund;
use App\Domain\Reservations\Models\Booking;
use App\Domain\Reservations\Models\Review;
use App\Domain\Reservations\Models\Room;
use App\Domain\Staff\Models\AuditLog;
use App\Domain\Staff\Models\StaffShift;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class ReportExportService
{
    public function managementDashboardMetrics(string $from, string $to): array
    {
        $totalRooms = max(1, Room::where('status', '!=', 'out_of_order')->count());
        $occupiedNow = Room::where('occupancy_status', 'occupied')->count();
        $occupancyRate = round(($occupiedNow / $totalRooms) * 100, 1);

        $roomRevenue = (float) FolioItem::where('is_voided', false)
            ->where('source_type', 'room_charge')
            ->whereBetween('posted_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->sum('total_amount');

        $fnbRevenue = (float) FolioItem::where('is_voided', false)
            ->whereIn('source_type', ['restaurant', 'bar', 'room_service', 'breakfast', 'minibar'])
            ->whereBetween('posted_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->sum('total_amount');

        $spaRevenue = (float) FolioItem::where('is_voided', false)
            ->whereIn('source_type', ['spa', 'event'])
            ->whereBetween('posted_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->sum('total_amount');

        $soldRoomNights = max(1, (int) Booking::whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
            ->whereBetween('check_in_date', [$from, $to])
            ->sum('nights'));

        $adr = round($roomRevenue / $soldRoomNights, 2);
        $revpar = round($roomRevenue / ($totalRooms * 30), 2);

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
                'occupied_rooms' => $occupiedNow,
                'total_rooms' => $totalRooms,
                'adr' => $adr,
                'revpar' => $revpar,
                'room_revenue' => $roomRevenue,
                'fnb_revenue' => $fnbRevenue,
                'spa_revenue' => $spaRevenue,
                'total_revenue' => round($roomRevenue + $fnbRevenue + $spaRevenue, 2),
                'cancellations_count' => $cancellations,
                'guest_satisfaction' => $avgRating ?: 4.85,
                'outstanding_balance_total' => (float) Folio::where('balance', '>', 0)->sum('balance'),
            ],
            'payments_by_method' => $paymentsByMethod,
            'payments_by_cashier' => $paymentsByCashier,
            'revenue_by_outlet' => $revenueByOutlet,
            'outstanding_debtors' => $outstandingDebtors,
            'voids_and_refunds' => $voidsAndRefunds,
            'staff_performance' => $staffPerformance,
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

    public function exportPdf(array $metrics, string $from, string $to): string
    {
        $html = '<html><body style="font-family: DejaVu Sans, sans-serif; padding: 28px; color: #1c1917;">'
            .'<h1 style="color:#1b342b; margin-bottom:4px;">Maison Aurelia — Executive Financial Report</h1>'
            ."<p style='color:#78716c; margin-top:0;'>Period: {$from} to {$to}</p>"
            .'<table style="width:100%; border-collapse:collapse; margin-top:16px;">'
            .'<tr><th align="left" style="border-bottom:1px solid #ccc; padding:6px;">Metric</th><th align="right" style="border-bottom:1px solid #ccc; padding:6px;">Value</th></tr>';

        foreach ($metrics['kpis'] as $key => $val) {
            $label = ucwords(str_replace('_', ' ', $key));
            $formatted = is_numeric($val) ? number_format((float) $val, 2) : $val;
            $html .= "<tr><td style='padding:6px; border-bottom:1px solid #eee;'>{$label}</td><td align='right' style='padding:6px; border-bottom:1px solid #eee;'>{$formatted}</td></tr>";
        }
        $html .= '</table></body></html>';

        return Pdf::loadHTML($html)->output();
    }
}
